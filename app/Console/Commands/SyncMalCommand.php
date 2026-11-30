<?php

namespace App\Console\Commands;

use App\Enums\CreatorKind;
use App\Enums\MalKind;
use App\Enums\MediaType;
use App\Enums\PublicationStatus;
use App\Models\Creator;
use App\Models\Genre;
use App\Models\Title;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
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
                            {--slug= : Sync only a specific title slug}
                            {--source=auto : Data source (auto, jikan, or anilist)}';

    protected $description = 'Sync metadata and cover images from Jikan API v4 (MyAnimeList) with AniList fallback';

    /** @var array<int, string> */
    protected $aliases = ['yomika:fetch-covers'];

    protected float $lastRequestAt = 0.0;

    public function handle(): int
    {
        $coversOnly = $this->option('covers-only')
            || str_contains((string) $this->input->getFirstArgument(), 'fetch-covers');
        $onlyMissing = (bool) $this->option('only-missing');
        $dryRun = (bool) $this->option('dry-run');
        $slugFilter = $this->option('slug');
        $source = strtolower((string) ($this->option('source') ?: 'auto'));
        if (! in_array($source, ['auto', 'jikan', 'anilist'], true)) {
            $source = 'auto';
        }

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

        $activeProvider = $source === 'anilist' ? 'anilist' : 'jikan';
        $total = $titles->count();
        $lowConfidence = [];
        $notFound = [];

        foreach ($titles as $idx => $title) {
            $num = $idx + 1;
            $item = null;
            $confidence = 'NOT FOUND';
            $kind = $title->mal_kind ?? ($title->media_type === MediaType::Manga ? MalKind::Manga : MalKind::Anime);

            try {
                if ($activeProvider === 'jikan') {
                    try {
                        [$item, $confidence, $kind] = $this->resolveJikanEntry($title, $overrides);
                    } catch (ConnectionException $e) {
                        if ($source === 'auto') {
                            $this->warn('Jikan API unreachable (' . $e->getMessage() . '). Switching to AniList GraphQL (idMal sync)...');
                            $activeProvider = 'anilist';
                            [$item, $confidence, $kind] = $this->resolveAnilistEntry($title, $overrides);
                        } else {
                            throw $e;
                        }
                    }
                } else {
                    [$item, $confidence, $kind] = $this->resolveAnilistEntry($title, $overrides);
                }
            } catch (ConnectionException $e) {
                $this->warn('Network unavailable or metadata API unreachable (' . $e->getMessage() . '). Exiting cleanly.');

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
            $matchedTitle = (string) ($item['title'] ?? 'Unknown');
            $flag = $confidence;

            if ($confidence === 'LOW CONFIDENCE') {
                $lowConfidence[] = "{$title->title} ({$title->slug}) -> {$matchedTitle} (#{$malId})";
            }

            $this->line("[{$num}/{$total}] {$title->title} -> Matched: {$matchedTitle} (#{$malId}) [{$flag}]");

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
                $imageUrl = $item['cover_url'] ?? null;

                if ($imageUrl) {
                    try {
                        $imgResp = $this->throttledGet($imageUrl, false);
                        if ($imgResp && $imgResp->successful() && strlen($imgResp->body()) > 512) {
                            $ext = strtolower((string) pathinfo((string) parse_url($imageUrl, PHP_URL_PATH), PATHINFO_EXTENSION));
                            if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                                $ext = 'jpg';
                            }
                            if ($ext === 'jpeg') {
                                $ext = 'jpg';
                            }
                            $coverRelPath = "covers/{$title->slug}.{$ext}";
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
                if ($title->release_year === null && ! empty($item['release_year'])) {
                    $title->release_year = (int) $item['release_year'];
                }

                if ($title->synopsis === null && ! empty($item['synopsis'])) {
                    $title->synopsis = $this->cleanSynopsis((string) $item['synopsis']);
                }

                if ($title->alternative_title === null && ! empty($item['alternative_title']) && strcasecmp($item['alternative_title'], $title->title) !== 0) {
                    $title->alternative_title = mb_strimwidth((string) $item['alternative_title'], 0, 250, '');
                }

                if ($kind === MalKind::Anime && $title->episodes_total === null && ! empty($item['episodes'])) {
                    $title->episodes_total = (int) $item['episodes'];
                }

                if ($kind === MalKind::Manga && $title->publication_status !== PublicationStatus::Ongoing) {
                    if ($title->chapters_total === null && ! empty($item['chapters'])) {
                        $title->chapters_total = (int) $item['chapters'];
                    }
                    if ($title->volumes_total === null && ! empty($item['volumes'])) {
                        $title->volumes_total = (int) $item['volumes'];
                    }
                }

                if (! empty($item['genres'])) {
                    $genreIds = collect($item['genres'])
                        ->filter()
                        ->unique()
                        ->map(function (string $gName) {
                            return Genre::query()->firstOrCreate(
                                ['slug' => Str::slug($gName) ?: 'genre'],
                                ['name' => $gName]
                            )->id;
                        })->all();
                    $title->genres()->syncWithoutDetaching($genreIds);
                }

                if (! empty($item['studios'])) {
                    $studioIds = collect($item['studios'])
                        ->filter()
                        ->unique()
                        ->map(function (string $sName) {
                            return Creator::query()->firstOrCreate(
                                ['name' => $sName, 'kind' => CreatorKind::Studio],
                                ['slug' => $this->uniqueCreatorSlug($sName, CreatorKind::Studio)]
                            )->id;
                        })->all();
                    $title->creators()->syncWithoutDetaching($studioIds);
                }

                if (! empty($item['authors'])) {
                    $authorIds = collect($item['authors'])
                        ->filter()
                        ->unique()
                        ->map(function (string $aName) {
                            return Creator::query()->firstOrCreate(
                                ['name' => $aName, 'kind' => CreatorKind::Author],
                                ['slug' => $this->uniqueCreatorSlug($aName, CreatorKind::Author)]
                            )->id;
                        })->all();
                    $title->creators()->syncWithoutDetaching($authorIds);
                }
            }

            $title->save();
        }

        $this->newLine();
        $this->info(" === SYNC SUMMARY (Provider: {$activeProvider}) ===");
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
                    return [$this->normalizeJikanItem($data, $kind), 'OK', $kind];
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

        foreach ($results as $item) {
            if (mb_strtolower(trim((string) ($item['title'] ?? ''))) === $needle) {
                return [$this->normalizeJikanItem($item, $kind), 'OK', $kind];
            }
        }

        foreach ($results as $item) {
            foreach (($item['titles'] ?? []) as $alt) {
                if (mb_strtolower(trim((string) ($alt['title'] ?? ''))) === $needle) {
                    return [$this->normalizeJikanItem($item, $kind), 'OK', $kind];
                }
            }
        }

        $expectedCount = $kind === MalKind::Manga ? $title->chapters_total : $title->episodes_total;
        if ($expectedCount !== null) {
            $field = $kind === MalKind::Manga ? 'chapters' : 'episodes';
            foreach ($results as $item) {
                if (isset($item[$field]) && (int) $item[$field] === (int) $expectedCount) {
                    return [$this->normalizeJikanItem($item, $kind), 'OK', $kind];
                }
            }
        }

        return [$this->normalizeJikanItem($results[0], $kind), 'LOW CONFIDENCE', $kind];
    }

    /**
     * @return array<string, mixed>
     */
    protected function normalizeJikanItem(array $item, MalKind $kind): array
    {
        $authors = [];
        if ($kind === MalKind::Manga && ! empty($item['authors'])) {
            $authors = collect($item['authors'])
                ->pluck('name')
                ->filter()
                ->map(function (string $aName) {
                    return str_contains($aName, ',')
                        ? trim(implode(' ', array_reverse(array_map('trim', explode(',', $aName, 2)))))
                        : $aName;
                })
                ->all();
        }

        return [
            'mal_id' => $item['mal_id'] ?? null,
            'title' => $item['title'] ?? 'Unknown',
            'alternative_title' => $item['title_english'] ?? null,
            'cover_url' => $item['images']['jpg']['large_image_url']
                ?? $item['images']['jpg']['image_url']
                ?? null,
            'release_year' => $item['year']
                ?? $item['aired']['prop']['from']['year']
                ?? $item['published']['prop']['from']['year']
                ?? null,
            'synopsis' => $item['synopsis'] ?? null,
            'episodes' => $item['episodes'] ?? null,
            'chapters' => $item['chapters'] ?? null,
            'volumes' => $item['volumes'] ?? null,
            'genres' => collect(array_merge(
                $item['genres'] ?? [],
                $item['themes'] ?? [],
                $item['demographics'] ?? []
            ))->pluck('name')->filter()->all(),
            'studios' => $kind === MalKind::Anime
                ? collect($item['studios'] ?? [])->pluck('name')->filter()->all()
                : [],
            'authors' => $authors,
        ];
    }

    /**
     * Fallback resolver using AniList public GraphQL API with MAL ID (idMal) alignment.
     *
     * @return array{0: ?array<string, mixed>, 1: string, 2: MalKind}
     */
    protected function resolveAnilistEntry(Title $title, array $overrides): array
    {
        $kind = ($title->mal_kind)
            ?? ($title->media_type === MediaType::Manga ? MalKind::Manga : MalKind::Anime);
        $alType = $kind === MalKind::Manga ? 'MANGA' : 'ANIME';
        $overrideId = $overrides[$title->slug] ?? $title->mal_id;

        $fields = 'id idMal format episodes chapters volumes startDate { year } '
            . 'title { romaji english native } synonyms description(asHtml: false) '
            . 'genres coverImage { extraLarge large } '
            . 'studios(isMain: true) { nodes { name } } '
            . 'staff(sort: RELEVANCE, perPage: 6) { edges { role node { name { full } } } }';

        if ($overrideId) {
            $resp = $this->throttledPost('https://graphql.anilist.co', [
                'query' => "query (\$idMal: Int, \$type: MediaType) { Media(idMal: \$idMal, type: \$type) { {$fields} } }",
                'variables' => ['idMal' => (int) $overrideId, 'type' => $alType],
            ]);

            if ($resp && $resp->successful()) {
                $media = $resp->json('data.Media');
                if (is_array($media)) {
                    return [$this->normalizeAnilistItem($media, $kind), 'OK', $kind];
                }
            }
        }

        $searchTerm = $this->sanitizeAnilistSearch($title->title);
        $resp = $this->throttledPost('https://graphql.anilist.co', [
            'query' => "query (\$search: String, \$type: MediaType) { Page(perPage: 10) { media(search: \$search, type: \$type) { {$fields} } } }",
            'variables' => ['search' => $searchTerm, 'type' => $alType],
        ]);

        if (! $resp || ! $resp->successful()) {
            return [null, 'NOT FOUND', $kind];
        }

        $results = $resp->json('data.Page.media');
        if (! is_array($results) || empty($results)) {
            return [null, 'NOT FOUND', $kind];
        }

        $needle = $this->normalizeCompare($title->title);
        $targetFormats = $this->mapFormatToAnilistFormats($title->format, $kind);

        // 1. Exact romaji/english/synonym match (prefer matching format)
        $exactMatches = [];
        foreach ($results as $item) {
            $candidates = array_filter(array_merge([
                $item['title']['romaji'] ?? null,
                $item['title']['english'] ?? null,
            ], $item['synonyms'] ?? []));

            foreach ($candidates as $cand) {
                if ($this->normalizeCompare((string) $cand) === $needle) {
                    $exactMatches[] = $item;
                    break;
                }
            }
        }

        if (! empty($exactMatches)) {
            foreach ($exactMatches as $em) {
                if (in_array($em['format'] ?? '', $targetFormats, true)) {
                    return [$this->normalizeAnilistItem($em, $kind), 'OK', $kind];
                }
            }

            return [$this->normalizeAnilistItem($exactMatches[0], $kind), 'OK', $kind];
        }

        // 2. Match by episode/chapter count + format
        $expectedCount = $kind === MalKind::Manga ? $title->chapters_total : $title->episodes_total;
        if ($expectedCount !== null) {
            $field = $kind === MalKind::Manga ? 'chapters' : 'episodes';
            foreach ($results as $item) {
                if (isset($item[$field]) && (int) $item[$field] === (int) $expectedCount) {
                    return [$this->normalizeAnilistItem($item, $kind), 'OK', $kind];
                }
            }
        }

        // 3. Fallback preferring format match, flagged LOW CONFIDENCE
        foreach ($results as $item) {
            if (in_array($item['format'] ?? '', $targetFormats, true)) {
                return [$this->normalizeAnilistItem($item, $kind), 'LOW CONFIDENCE', $kind];
            }
        }

        return [$this->normalizeAnilistItem($results[0], $kind), 'LOW CONFIDENCE', $kind];
    }

    /**
     * @return array<string, mixed>
     */
    protected function normalizeAnilistItem(array $item, MalKind $kind): array
    {
        $authors = [];
        if ($kind === MalKind::Manga) {
            foreach (($item['staff']['edges'] ?? []) as $edge) {
                $role = strtolower((string) ($edge['role'] ?? ''));
                $name = $edge['node']['name']['full'] ?? null;
                if ($name && (str_contains($role, 'story') || str_contains($role, 'art') || str_contains($role, 'original creator')) && ! str_contains($role, 'assistant') && ! str_contains($role, 'translator')) {
                    $authors[] = $name;
                }
            }
        }

        return [
            'mal_id' => $item['idMal'] ?? null,
            'title' => $item['title']['romaji'] ?? ($item['title']['english'] ?? 'Unknown'),
            'alternative_title' => $item['title']['english'] ?? null,
            'cover_url' => $item['coverImage']['extraLarge']
                ?? $item['coverImage']['large']
                ?? null,
            'release_year' => $item['startDate']['year'] ?? null,
            'synopsis' => $item['description'] ?? null,
            'episodes' => $item['episodes'] ?? null,
            'chapters' => $item['chapters'] ?? null,
            'volumes' => $item['volumes'] ?? null,
            'genres' => $item['genres'] ?? [],
            'studios' => $kind === MalKind::Anime
                ? collect($item['studios']['nodes'] ?? [])->pluck('name')->filter()->all()
                : [],
            'authors' => $authors,
        ];
    }

    protected function normalizeCompare(string $value): string
    {
        $v = mb_strtolower(trim($value));
        $v = str_replace(['ou', 'oo', 'ū', 'ō'], ['o', 'o', 'u', 'o'], $v);
        $v = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $v) ?? $v;

        return trim(preg_replace('/\s+/', ' ', $v) ?? $v);
    }

    protected function sanitizeAnilistSearch(string $title): string
    {
        return trim(str_replace(['(TV)', '(Movie)'], '', $title));
    }

    protected function mapFormatToAnilistFormats(?string $format, MalKind $kind): array
    {
        if ($kind === MalKind::Manga) {
            return ['MANGA', 'ONE_SHOT', 'NOVEL'];
        }

        return match ($format) {
            'TV' => ['TV', 'TV_SHORT'],
            'Movie' => ['MOVIE'],
            'OVA' => ['OVA'],
            'ONA' => ['ONA'],
            'Special', 'TV Special' => ['SPECIAL', 'TV_SHORT', 'OVA'],
            'Music' => ['MUSIC'],
            default => ['TV', 'MOVIE', 'OVA', 'ONA', 'SPECIAL'],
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

    protected function httpClient(): PendingRequest
    {
        $client = Http::connectTimeout(12)
            ->timeout(20)
            ->withHeaders(['User-Agent' => 'YOMIKA/1.0 (Personal Anime & Manga Library)']);

        $cainfo = (string) ini_get('curl.cainfo');
        if ($cainfo === '' && file_exists('C:\\laragon\\etc\\ssl\\cacert.pem')) {
            $client = $client->withOptions(['verify' => 'C:\\laragon\\etc\\ssl\\cacert.pem']);
        }

        return $client;
    }

    protected function throttledGet(string $url, bool $enforceDelay = true, array $query = []): ?Response
    {
        return $this->sendWithRetry('get', $url, $query, $enforceDelay, 1100);
    }

    protected function throttledPost(string $url, array $payload): ?Response
    {
        return $this->sendWithRetry('post', $url, $payload, true, 1200);
    }

    protected function sendWithRetry(string $method, string $url, array $data, bool $enforceDelay, int $minGapMs): ?Response
    {
        $maxAttempts = 4;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            if ($enforceDelay && $this->lastRequestAt > 0.0) {
                $elapsedMs = (microtime(true) - $this->lastRequestAt) * 1000.0;
                if ($elapsedMs < (float) $minGapMs) {
                    usleep((int) (((float) $minGapMs - $elapsedMs) * 1000.0));
                }
            }

            $this->lastRequestAt = microtime(true);

            try {
                $client = $this->httpClient();
                $response = $method === 'post'
                    ? $client->post($url, $data)
                    : $client->get($url, $data);
            } catch (ConnectionException $e) {
                if ($attempt === 1) {
                    throw $e;
                }
                sleep(5);
                continue;
            }

            if ($response->status() === 429 || $response->serverError()) {
                if ($attempt < $maxAttempts) {
                    $retryAfter = (int) $response->header('Retry-After', '5');
                    sleep(max(5, min(65, $retryAfter)));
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
