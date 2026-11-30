<?php

namespace App\Console\Commands;

use App\Enums\CreatorKind;
use App\Enums\MalKind;
use App\Enums\MediaType;
use App\Models\Creator;
use App\Models\Genre;
use App\Models\Title;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SyncMalCommand extends Command
{
    protected $signature = 'yomika:sync-mal
                            {--only-missing : Only sync titles missing cover or metadata}
                            {--covers-only : Download covers only without updating metadata}
                            {--dry-run : Preview matches without writing files or database changes}
                            {--slug= : Sync only a specific title slug}';

    protected $description = 'Sync metadata and cover images from Jikan API v4 (MyAnimeList) with rate limiting';

    /** @var array<int, string> */
    protected $aliases = ['yomika:fetch-covers'];

    protected float $lastRequestAt = 0.0;

    public function handle(): int
    {
        $coversOnly = $this->option('covers-only')
            || $this->input->getFirstArgument() === 'yomika:fetch-covers';
        $onlyMissing = (bool) $this->option('only-missing');
        $dryRun = (bool) $this->option('dry-run');
        $slugFilter = $this->option('slug');

        $overridesPath = database_path('data/mal_overrides.php');
        $overrides = file_exists($overridesPath) ? (array) require $overridesPath : [];

        $query = Title::query()->with(['genres', 'creators'])->orderBy('id');
        if ($slugFilter) {
            $query->where('slug', $slugFilter);
        }

        $titles = $query->get();
        if ($titles->isEmpty()) {
            $this->warn('No matching titles found to sync.');

            return self::SUCCESS;
        }

        if ($onlyMissing) {
            $titles = $titles->filter(function (Title $t) use ($coversOnly) {
                $hasCover = $t->cover_path && Storage::disk('public')->exists($t->cover_path);
                if ($coversOnly) {
                    return ! $hasCover;
                }

                return ! $hasCover || $t->synopsis === null || $t->release_year === null;
            })->values();

            if ($titles->isEmpty()) {
                $this->info('All targeted titles already have covers and metadata.');

                return self::SUCCESS;
            }
        }

        $total = $titles->count();
        $lowConfidence = [];
        $notFound = [];

        foreach ($titles as $idx => $title) {
            $num = $idx + 1;

            try {
                [$item, $confidence, $kind] = $this->resolveJikanEntry($title, $overrides);
            } catch (ConnectionException $e) {
                $this->warn('Network unavailable or Jikan API unreachable (' . $e->getMessage() . '). Exiting cleanly.');

                return self::SUCCESS;
            } catch (\Throwable $e) {
                $notFound[] = "{$title->title} ({$title->slug})";
                $this->line("[{$num}/{$total}] {$title->title} -> Matched: None (#0) [NOT FOUND]");
                continue;
            }

            if ($item === null) {
                $notFound[] = "{$title->title} ({$title->slug})";
                $this->line("[{$num}/{$total}] {$title->title} -> Matched: None (#0) [NOT FOUND]");
                continue;
            }

            $malId = (int) ($item['mal_id'] ?? 0);
            $malTitle = (string) ($item['title'] ?? 'Unknown');
            $flag = $confidence;

            if ($confidence === 'LOW CONFIDENCE') {
                $lowConfidence[] = "{$title->title} ({$title->slug}) -> {$malTitle} (#{$malId})";
            }

            $this->line("[{$num}/{$total}] {$title->title} -> Matched: {$malTitle} (#{$malId}) [{$flag}]");

            if ($dryRun) {
                continue;
            }

            if ($malId > 0) {
                $title->mal_id = $malId;
                $title->mal_kind = $kind;
            }

            // Cover download
            $hasCover = $title->cover_path && Storage::disk('public')->exists($title->cover_path);
            if (! ($onlyMissing && $hasCover)) {
                $imageUrl = $item['images']['jpg']['large_image_url']
                    ?? $item['images']['jpg']['image_url']
                    ?? null;

                if ($imageUrl) {
                    try {
                        $imgResp = $this->throttledGet($imageUrl, false);
                        if ($imgResp && $imgResp->successful() && strlen($imgResp->body()) > 512) {
                            $coverRelPath = "covers/{$title->slug}.jpg";
                            Storage::disk('public')->put($coverRelPath, $imgResp->body());
                            $title->cover_path = $coverRelPath;
                        }
                    } catch (\Throwable) {
                        // Keep existing or placeholder cover if image fetch fails.
                    }
                }
            }

            // Metadata (only fill fields that are currently null)
            if (! $coversOnly) {
                if ($title->release_year === null) {
                    $year = $item['year']
                        ?? $item['aired']['prop']['from']['year']
                        ?? $item['published']['prop']['from']['year']
                        ?? null;
                    if ($year) {
                        $title->release_year = (int) $year;
                    }
                }

                if ($title->synopsis === null && ! empty($item['synopsis'])) {
                    $cleanSynopsis = preg_replace('/\s*\[Written by MAL Rewrite\]\s*$/i', '', (string) $item['synopsis']);
                    $title->synopsis = trim((string) $cleanSynopsis) ?: null;
                }

                if ($title->alternative_title === null && ! empty($item['title_english']) && strcasecmp($item['title_english'], $title->title) !== 0) {
                    $title->alternative_title = (string) $item['title_english'];
                }

                if ($kind === MalKind::Anime && $title->episodes_total === null && ! empty($item['episodes'])) {
                    $title->episodes_total = (int) $item['episodes'];
                }

                if ($kind === MalKind::Manga) {
                    if ($title->chapters_total === null && ! empty($item['chapters'])) {
                        $title->chapters_total = (int) $item['chapters'];
                    }
                    if ($title->volumes_total === null && ! empty($item['volumes'])) {
                        $title->volumes_total = (int) $item['volumes'];
                    }
                }

                // Genres, themes, demographics
                $genreNames = collect(array_merge(
                    $item['genres'] ?? [],
                    $item['themes'] ?? [],
                    $item['demographics'] ?? []
                ))
                    ->pluck('name')
                    ->filter()
                    ->unique();

                if ($genreNames->isNotEmpty()) {
                    $genreIds = $genreNames->map(function (string $gName) {
                        return Genre::query()->firstOrCreate(
                            ['slug' => Str::slug($gName) ?: 'genre'],
                            ['name' => $gName]
                        )->id;
                    })->all();
                    $title->genres()->syncWithoutDetaching($genreIds);
                }

                // Studios / Authors
                if ($kind === MalKind::Anime && ! empty($item['studios'])) {
                    $studioIds = collect($item['studios'])
                        ->pluck('name')
                        ->filter()
                        ->map(function (string $sName) {
                            return Creator::query()->firstOrCreate(
                                ['name' => $sName, 'kind' => CreatorKind::Studio],
                                ['slug' => $this->uniqueCreatorSlug($sName, CreatorKind::Studio)]
                            )->id;
                        })->all();
                    $title->creators()->syncWithoutDetaching($studioIds);
                }

                if ($kind === MalKind::Manga && ! empty($item['authors'])) {
                    $authorIds = collect($item['authors'])
                        ->pluck('name')
                        ->filter()
                        ->map(function (string $aName) {
                            $cleanName = str_contains($aName, ',')
                                ? trim(implode(' ', array_reverse(array_map('trim', explode(',', $aName, 2)))))
                                : $aName;

                            return Creator::query()->firstOrCreate(
                                ['name' => $cleanName, 'kind' => CreatorKind::Author],
                                ['slug' => $this->uniqueCreatorSlug($cleanName, CreatorKind::Author)]
                            )->id;
                        })->all();
                    $title->creators()->syncWithoutDetaching($authorIds);
                }
            }

            $title->save();
        }

        $this->newLine();
        $this->info('=== SYNC SUMMARY ===');
        $this->line('Processed: ' . $total);
        $this->line('Low Confidence (' . count($lowConfidence) . '):');
        foreach ($lowConfidence as $line) {
            $this->warn('  - ' . $line);
        }
        $this->line('Not Found (' . count($notFound) . '):');
        foreach ($notFound as $line) {
            $this->error('  - ' . $line);
        }

        return self::SUCCESS;
    }

    /**
     * @return array{0: ?array<string, mixed>, 1: string, 2: MalKind}
     */
    protected function resolveJikanEntry(Title $title, array $overrides): array
    {
        $kind = ($title->mal_kind)
            ?? ($title->media_type === MediaType::Manga ? MalKind::Manga : MalKind::Anime);

        $overrideId = $overrides[$title->slug] ?? $title->mal_id;

        if ($overrideId) {
            $resp = $this->throttledGet("https://api.jikan.moe/v4/{$kind->value}/{$overrideId}");
            if ($resp && $resp->successful()) {
                $data = $resp->json('data');
                if (is_array($data)) {
                    return [$data, 'OK', $kind];
                }
            }
        }

        $params = [
            'q' => $title->title,
            'limit' => 10,
        ];

        $jikanType = $this->mapFormatToJikanType($title->format, $kind);
        if ($jikanType !== null) {
            $params['type'] = $jikanType;
        }

        $resp = $this->throttledGet('https://api.jikan.moe/v4/' . $kind->value, true, $params);
        if (! $resp || ! $resp->successful()) {
            return [null, 'NOT FOUND', $kind];
        }

        $results = $resp->json('data');
        if (! is_array($results) || empty($results)) {
            return [null, 'NOT FOUND', $kind];
        }

        $needle = mb_strtolower(trim($title->title));

        // 1. Exact title match (case-insensitive, punctuation intact)
        foreach ($results as $item) {
            if (mb_strtolower(trim((string) ($item['title'] ?? ''))) === $needle) {
                return [$item, 'OK', $kind];
            }
        }

        // 2. Match inside titles[] array
        foreach ($results as $item) {
            foreach (($item['titles'] ?? []) as $alt) {
                if (mb_strtolower(trim((string) ($alt['title'] ?? ''))) === $needle) {
                    return [$item, 'OK', $kind];
                }
            }
        }

        // 3. Same episode/chapter count
        $expectedCount = $kind === MalKind::Manga ? $title->chapters_total : $title->episodes_total;
        if ($expectedCount !== null) {
            $field = $kind === MalKind::Manga ? 'chapters' : 'episodes';
            foreach ($results as $item) {
                if (isset($item[$field]) && (int) $item[$field] === (int) $expectedCount) {
                    return [$item, 'OK', $kind];
                }
            }
        }

        // 4. Fallback first result flagged LOW CONFIDENCE
        return [$results[0], 'LOW CONFIDENCE', $kind];
    }

    protected function mapFormatToJikanType(?string $format, MalKind $kind): ?string
    {
        if (! $format) {
            return null;
        }

        if ($kind === MalKind::Anime) {
            return match ($format) {
                'TV' => 'tv',
                'Movie' => 'movie',
                'OVA' => 'ova',
                'ONA' => 'ona',
                'Special' => 'special',
                'TV Special' => 'tv_special',
                'Music' => 'music',
                default => null,
            };
        }

        return match ($format) {
            'Manga' => 'manga',
            'Light Novel' => 'lightnovel',
            'Manhwa' => 'manhwa',
            default => null,
        };
    }

    protected function throttledGet(string $url, bool $enforceJikanDelay = true, array $query = []): ?Response
    {
        $maxAttempts = 4;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            if ($enforceJikanDelay && $this->lastRequestAt > 0.0) {
                $elapsedMs = (microtime(true) - $this->lastRequestAt) * 1000.0;
                if ($elapsedMs < 1100.0) {
                    usleep((int) ((1100.0 - $elapsedMs) * 1000.0));
                }
            }

            $this->lastRequestAt = microtime(true);

            try {
                $response = Http::timeout(20)
                    ->withHeaders(['User-Agent' => 'YOMIKA/1.0 (Personal Anime & Manga Library)'])
                    ->get($url, $query);
            } catch (ConnectionException $e) {
                if ($attempt === 1) {
                    throw $e;
                }
                sleep(5);
                continue;
            }

            if ($response->status() === 429 || $response->serverError()) {
                if ($attempt < $maxAttempts) {
                    sleep(5);
                    continue;
                }
            }

            return $response;
        }

        return null;
    }

    protected function uniqueCreatorSlug(string $name, CreatorKind $kind): string
    {
        $base = Str::slug($name . '-' . $kind->value) ?: 'creator';
        $slug = $base;
        $counter = 2;

        while (Creator::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
