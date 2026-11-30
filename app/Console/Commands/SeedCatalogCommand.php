<?php

namespace App\Console\Commands;

use App\Enums\CreatorKind;
use App\Enums\MalKind;
use App\Enums\MediaType;
use App\Enums\PublicationStatus;
use App\Models\Creator;
use App\Models\Genre;
use App\Models\Title;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SeedCatalogCommand extends Command
{
    protected $signature = 'yomika:seed-catalog
                            {--target=1000 : Desired total catalog titles}
                            {--skip-covers : Do not download cover images}
                            {--resume-covers : Download missing cover images for existing titles via batched idMal lookup}';

    protected $description = 'Populate the catalog with popular non-adult anime and manga from AniList (with idMal) up to the target count and export catalog_extra.json';

    public function handle(): int
    {
        $targetTotal = max(200, (int) $this->option('target'));
        $currentCount = Title::withTrashed()->count();

        if ($currentCount >= $targetTotal) {
            $this->info("Catalog already has {$currentCount} titles (target: {$targetTotal}).");
            if ($this->option('resume-covers')) {
                $this->resumeMissingCovers();
            }
            $this->exportExtraSnapshot();

            return self::SUCCESS;
        }

        $needed = $targetTotal - $currentCount;
        $animeTarget = (int) ceil($needed * 0.62);
        $mangaTarget = $needed - $animeTarget;

        $this->info("Current catalog: {$currentCount}. Fetching {$animeTarget} anime + {$mangaTarget} manga to reach {$targetTotal}...");

        $existingAnimeMal = Title::withTrashed()
            ->where('mal_kind', MalKind::Anime->value)
            ->whereNotNull('mal_id')
            ->pluck('mal_id')
            ->flip()
            ->all();

        $existingMangaMal = Title::withTrashed()
            ->where('mal_kind', MalKind::Manga->value)
            ->whereNotNull('mal_id')
            ->pluck('mal_id')
            ->flip()
            ->all();

        $existingSlugs = Title::withTrashed()->pluck('slug')->flip()->all();
        $existingNameKeys = Title::withTrashed()
            ->get(['title', 'media_type'])
            ->map(fn (Title $t) => $t->media_type->value . ':' . mb_strtolower(trim($t->title)))
            ->flip()
            ->all();

        $adminId = User::query()->orderBy('id')->value('id');

        $animeItems = $this->fetchPopularMedia('ANIME', $animeTarget, $existingAnimeMal, $existingNameKeys);
        $mangaItems = $this->fetchPopularMedia('MANGA', $mangaTarget, $existingMangaMal, $existingNameKeys);

        $allNew = array_merge($animeItems, $mangaItems);
        $this->info('Fetched ' . count($allNew) . ' unique new titles. Saving to database...');

        $genreCache = Genre::query()->pluck('id', 'slug')->all();
        $creatorCache = [];
        foreach (Creator::query()->get(['id', 'name', 'kind']) as $c) {
            $creatorCache[$c->kind->value . ':' . mb_strtolower($c->name)] = $c->id;
        }

        $createdTitles = [];

        DB::transaction(function () use ($allNew, $adminId, &$existingSlugs, &$genreCache, &$creatorCache, &$createdTitles) {
            foreach ($allNew as $item) {
                $isManga = $item['media_type'] === MediaType::Manga;
                $slug = $this->uniqueSlug($item['title'], $existingSlugs);

                $title = Title::query()->create([
                    'title' => mb_strimwidth($item['title'], 0, 250, ''),
                    'slug' => $slug,
                    'alternative_title' => $item['alternative_title'] ? mb_strimwidth($item['alternative_title'], 0, 250, '') : null,
                    'media_type' => $item['media_type'],
                    'synopsis' => $item['synopsis'],
                    'release_year' => $item['release_year'],
                    'format' => $item['format'],
                    'publication_status' => $item['publication_status'],
                    'episodes_total' => $isManga ? null : $item['episodes'],
                    'chapters_total' => $isManga && $item['publication_status'] !== PublicationStatus::Ongoing ? $item['chapters'] : null,
                    'volumes_total' => $isManga && $item['publication_status'] !== PublicationStatus::Ongoing ? $item['volumes'] : null,
                    'mal_id' => $item['mal_id'],
                    'mal_kind' => $isManga ? MalKind::Manga : MalKind::Anime,
                    'created_by' => $adminId,
                ]);

                if (! empty($item['genres'])) {
                    $gIds = [];
                    foreach (array_unique($item['genres']) as $gName) {
                        $gSlug = Str::slug($gName) ?: 'genre';
                        if (! isset($genreCache[$gSlug])) {
                            $g = Genre::query()->firstOrCreate(['slug' => $gSlug], ['name' => $gName]);
                            $genreCache[$gSlug] = $g->id;
                        }
                        $gIds[] = $genreCache[$gSlug];
                    }
                    $title->genres()->sync($gIds);
                }

                if (! empty($item['creators'])) {
                    $cIds = [];
                    foreach ($item['creators'] as $cData) {
                        $ckey = $cData['kind']->value . ':' . mb_strtolower($cData['name']);
                        if (! isset($creatorCache[$ckey])) {
                            $cSlug = $this->uniqueCreatorSlug($cData['name'], $cData['kind']);
                            $c = Creator::query()->firstOrCreate(
                                ['name' => mb_strimwidth($cData['name'], 0, 175, ''), 'kind' => $cData['kind']],
                                ['slug' => $cSlug]
                            );
                            $creatorCache[$ckey] = $c->id;
                        }
                        $cIds[] = $creatorCache[$ckey];
                    }
                    $title->creators()->sync(array_unique($cIds));
                }

                $createdTitles[] = [
                    'model' => $title,
                    'cover_url' => $item['cover_url'],
                ];
            }
        });

        if (! $this->option('skip-covers') && ! empty($createdTitles)) {
            $this->downloadCoversInBatches($createdTitles);
        }

        $this->exportExtraSnapshot();

        $finalCount = Title::withTrashed()->count();
        $this->info("Done! Total catalog titles now: {$finalCount}.");

        return self::SUCCESS;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function fetchPopularMedia(string $alType, int $limit, array &$seenMalIds, array &$seenNameKeys): array
    {
        if ($limit <= 0) {
            return [];
        }

        $collected = [];
        $page = 1;
        $maxPages = 22;

        $query = <<<'GQL'
        query ($page: Int, $type: MediaType) {
          Page(page: $page, perPage: 50) {
            pageInfo { hasNextPage }
            media(type: $type, sort: POPULARITY_DESC, isAdult: false) {
              idMal
              format
              status
              episodes
              chapters
              volumes
              startDate { year }
              title { romaji english }
              description(asHtml: false)
              genres
              coverImage { extraLarge large }
              studios(isMain: true) { nodes { name } }
              staff(sort: RELEVANCE, perPage: 4) {
                edges { role node { name { full } } }
              }
            }
          }
        }
        GQL;

        while (count($collected) < $limit && $page <= $maxPages) {
            $resp = $this->postGraphql($query, ['page' => $page, 'type' => $alType]);
            if (! $resp) {
                break;
            }

            $pageData = $resp['data']['Page'] ?? null;
            $items = $pageData['media'] ?? [];
            if (empty($items)) {
                break;
            }

            foreach ($items as $raw) {
                $malId = $raw['idMal'] ?? null;
                if (! $malId || isset($seenMalIds[$malId])) {
                    continue;
                }

                $titleName = trim((string) ($raw['title']['romaji'] ?? $raw['title']['english'] ?? ''));
                if ($titleName === '') {
                    continue;
                }

                $mediaType = $alType === 'MANGA' ? MediaType::Manga : MediaType::Anime;
                $nameKey = $mediaType->value . ':' . mb_strtolower($titleName);
                if (isset($seenNameKeys[$nameKey])) {
                    continue;
                }

                $seenMalIds[$malId] = true;
                $seenNameKeys[$nameKey] = true;

                $creators = [];
                if ($alType === 'ANIME') {
                    foreach (($raw['studios']['nodes'] ?? []) as $st) {
                        if (! empty($st['name'])) {
                            $creators[] = ['name' => $st['name'], 'kind' => CreatorKind::Studio];
                        }
                    }
                } else {
                    foreach (($raw['staff']['edges'] ?? []) as $edge) {
                        $role = strtolower((string) ($edge['role'] ?? ''));
                        $name = $edge['node']['name']['full'] ?? null;
                        if ($name && (str_contains($role, 'story') || str_contains($role, 'art') || str_contains($role, 'original')) && ! str_contains($role, 'assistant') && ! str_contains($role, 'translator')) {
                            $creators[] = ['name' => $name, 'kind' => CreatorKind::Author];
                        }
                    }
                }

                $alt = $raw['title']['english'] ?? null;
                if ($alt && strcasecmp($alt, $titleName) === 0) {
                    $alt = null;
                }

                $collected[] = [
                    'mal_id' => (int) $malId,
                    'title' => $titleName,
                    'alternative_title' => $alt,
                    'media_type' => $mediaType,
                    'format' => $this->mapFormat($raw['format'] ?? null, $alType),
                    'publication_status' => $this->mapStatus($raw['status'] ?? null),
                    'release_year' => $raw['startDate']['year'] ?? null,
                    'episodes' => $raw['episodes'] ?? null,
                    'chapters' => $raw['chapters'] ?? null,
                    'volumes' => $raw['volumes'] ?? null,
                    'synopsis' => $this->cleanSynopsis((string) ($raw['description'] ?? '')),
                    'genres' => $raw['genres'] ?? [],
                    'creators' => $creators,
                    'cover_url' => $raw['coverImage']['extraLarge'] ?? ($raw['coverImage']['large'] ?? null),
                ];

                if (count($collected) >= $limit) {
                    break;
                }
            }

            $this->line("Fetched {$alType} page {$page} (" . count($collected) . "/{$limit})");
            if (! ($pageData['pageInfo']['hasNextPage'] ?? false)) {
                break;
            }

            $page++;
            usleep(850_000);
        }

        return $collected;
    }

    protected function postGraphql(string $query, array $variables): ?array
    {
        $caOptions = $this->caOptions();

        for ($attempt = 1; $attempt <= 4; $attempt++) {
            try {
                $resp = Http::connectTimeout(15)
                    ->timeout(25)
                    ->withOptions($caOptions)
                    ->withHeaders(['User-Agent' => 'YOMIKA/1.0'])
                    ->post('https://graphql.anilist.co', [
                        'query' => $query,
                        'variables' => $variables,
                    ]);

                if ($resp->status() === 429 || $resp->serverError()) {
                    $wait = max(5, min(65, (int) $resp->header('Retry-After', '5')));
                    sleep($wait);
                    continue;
                }

                if ($resp->successful()) {
                    return $resp->json();
                }
            } catch (\Throwable $e) {
                if ($attempt === 4) {
                    $this->warn('GraphQL request failed: ' . $e->getMessage());

                    return null;
                }
                sleep(3);
            }
        }

        return null;
    }

    protected function downloadCoversInBatches(array $entries): void
    {
        $total = count($entries);
        $this->info("Downloading {$total} cover images...");
        $caOptions = $this->caOptions();
        $done = 0;

        foreach (array_chunk($entries, 10) as $batch) {
            $responses = Http::pool(function (Pool $pool) use ($batch, $caOptions) {
                $reqs = [];
                foreach ($batch as $idx => $entry) {
                    if (empty($entry['cover_url'])) {
                        continue;
                    }
                    $reqs[] = $pool->as((string) $idx)
                        ->connectTimeout(10)
                        ->timeout(20)
                        ->withOptions($caOptions)
                        ->get($entry['cover_url']);
                }

                return $reqs;
            });

            foreach ($batch as $idx => $entry) {
                /** @var Title $title */
                $title = $entry['model'];
                $resp = $responses[(string) $idx] ?? null;

                if ($resp && ! $resp instanceof \Throwable && $resp->successful() && strlen($resp->body()) > 512) {
                    $ext = strtolower((string) pathinfo((string) parse_url((string) $entry['cover_url'], PHP_URL_PATH), PATHINFO_EXTENSION));
                    if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                        $ext = 'jpg';
                    }
                    if ($ext === 'jpeg') {
                        $ext = 'jpg';
                    }
                    $rel = "covers/{$title->slug}.{$ext}";
                    Storage::disk('public')->put($rel, $resp->body());
                    $title->update(['cover_path' => $rel]);
                }
            }

            $done += count($batch);
            if ($done % 100 === 0 || $done === $total) {
                $this->line("Covers downloaded: {$done}/{$total}");
            }
            usleep(120_000);
        }
    }

    protected function resumeMissingCovers(): void
    {
        $missing = Title::query()
            ->where(function ($q) {
                $q->whereNull('cover_path')->orWhere('cover_path', '');
            })
            ->whereNotNull('mal_id')
            ->orderBy('id')
            ->get();

        if ($missing->isEmpty()) {
            $this->info('No missing covers left to download.');

            return;
        }

        $this->info('Resolving cover URLs for ' . $missing->count() . ' titles in batches of 50...');
        $query = 'query ($ids: [Int], $type: MediaType) { Page(perPage: 50) { media(idMal_in: $ids, type: $type) { idMal coverImage { extraLarge large } } } }';
        $toDownload = [];

        foreach ($missing->groupBy(fn (Title $t) => $t->mal_kind?->value ?? 'anime') as $kindVal => $group) {
            $alType = $kindVal === 'manga' ? 'MANGA' : 'ANIME';
            foreach ($group->chunk(50) as $chunk) {
                $ids = $chunk->pluck('mal_id')->map(fn ($id) => (int) $id)->values()->all();
                $resp = $this->postGraphql($query, ['ids' => $ids, 'type' => $alType]);
                $mediaByMal = collect($resp['data']['Page']['media'] ?? [])->keyBy('idMal');

                foreach ($chunk as $title) {
                    $m = $mediaByMal->get($title->mal_id);
                    $url = $m['coverImage']['extraLarge'] ?? ($m['coverImage']['large'] ?? null);
                    if ($url) {
                        $toDownload[] = ['model' => $title, 'cover_url' => $url];
                    }
                }
                usleep(850_000);
            }
        }

        if (! empty($toDownload)) {
            $this->downloadCoversInBatches($toDownload);
        }
    }

    protected function exportExtraSnapshot(): void
    {
        $coreCount = 178;
        $extras = Title::query()
            ->with(['genres:id,name,slug', 'creators:id,name,slug,kind'])
            ->orderBy('id')
            ->skip($coreCount)
            ->take(2000)
            ->get();

        if ($extras->isEmpty()) {
            return;
        }

        $payload = $extras->map(function (Title $t) {
            return [
                'title' => $t->title,
                'slug' => $t->slug,
                'alternative_title' => $t->alternative_title,
                'media_type' => $t->media_type->value,
                'synopsis' => $t->synopsis,
                'cover_path' => $t->cover_path,
                'release_year' => $t->release_year,
                'format' => $t->format,
                'publication_status' => $t->publication_status->value,
                'episodes_total' => $t->episodes_total,
                'chapters_total' => $t->chapters_total,
                'volumes_total' => $t->volumes_total,
                'mal_id' => $t->mal_id,
                'mal_kind' => $t->mal_kind?->value,
                'genres' => $t->genres->map(fn ($g) => ['name' => $g->name, 'slug' => $g->slug])->values()->all(),
                'creators' => $t->creators->map(fn ($c) => ['name' => $c->name, 'slug' => $c->slug, 'kind' => $c->kind->value])->values()->all(),
            ];
        })->values()->all();

        file_put_contents(
            database_path('data/catalog_extra.json'),
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );

        $this->info('Exported ' . count($payload) . ' extra titles to database/data/catalog_extra.json.');
    }

    protected function caOptions(): array
    {
        $cainfo = (string) ini_get('curl.cainfo');
        if ($cainfo === '' && file_exists('C:\\laragon\\etc\\ssl\\cacert.pem')) {
            return ['verify' => 'C:\\laragon\\etc\\ssl\\cacert.pem'];
        }

        return [];
    }

    protected function mapFormat(?string $format, string $alType): string
    {
        if ($alType === 'MANGA') {
            return match ($format) {
                'NOVEL' => 'Light Novel',
                'ONE_SHOT' => 'One-shot',
                default => 'Manga',
            };
        }

        return match ($format) {
            'TV', 'TV_SHORT' => 'TV',
            'MOVIE' => 'Movie',
            'OVA' => 'OVA',
            'ONA' => 'ONA',
            'SPECIAL' => 'Special',
            'MUSIC' => 'Music',
            default => 'TV',
        };
    }

    protected function mapStatus(?string $status): PublicationStatus
    {
        return match ($status) {
            'RELEASING' => PublicationStatus::Ongoing,
            'NOT_YET_RELEASED' => PublicationStatus::Upcoming,
            'HIATUS' => PublicationStatus::Hiatus,
            'CANCELLED' => PublicationStatus::Cancelled,
            default => PublicationStatus::Completed,
        };
    }

    protected function cleanSynopsis(string $raw): ?string
    {
        $text = preg_replace('/<br\s*\/?>/i', "\n", $raw) ?? $raw;
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s*\[Written by MAL Rewrite\]\s*$/i', '', $text) ?? $text;
        $text = preg_replace('/\n{3,}/', "\n\n", $text) ?? $text;
        $trimmed = trim($text);

        return $trimmed !== '' ? $trimmed : null;
    }

    protected function uniqueSlug(string $title, array &$usedSlugs): string
    {
        $base = Str::slug($title) ?: 'title';
        $base = mb_substr($base, 0, 235);
        $slug = $base;
        $counter = 2;

        while (isset($usedSlugs[$slug])) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        $usedSlugs[$slug] = true;

        return $slug;
    }

    protected function uniqueCreatorSlug(string $name, CreatorKind $kind): string
    {
        $base = Str::slug($name . '-' . $kind->value) ?: 'creator';
        $base = mb_substr($base, 0, 185);
        $slug = $base;
        $counter = 2;

        while (Creator::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
