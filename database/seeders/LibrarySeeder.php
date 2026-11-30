<?php

namespace Database\Seeders;

use App\Enums\CreatorKind;
use App\Enums\JournalKind;
use App\Enums\LibraryStatus;
use App\Enums\MalKind;
use App\Enums\MediaType;
use App\Enums\PriorityLevel;
use App\Enums\ProgressMetric;
use App\Enums\PublicationStatus;
use App\Enums\RelationType;
use App\Models\ActivityLog;
use App\Models\Collection;
use App\Models\Creator;
use App\Models\Genre;
use App\Models\JournalEntry;
use App\Models\LibraryEntry;
use App\Models\ProgressLog;
use App\Models\Tag;
use App\Models\Title;
use App\Models\TitleRelation;
use App\Models\User;
use App\Notifications\YomikaNotification;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LibrarySeeder extends Seeder
{
    protected array $usedSlugs = [];

    protected array $tagCache = [];

    public function run(): void
    {
        mt_srand(2026);

        $selwatch = User::query()->where('username', 'selwatch')->firstOrFail();
        $admin = User::query()->where('username', 'admin')->firstOrFail();

        $animeRows = $this->parseCsv(database_path('data/anime.csv'), 4);
        $mangaRows = $this->parseCsv(database_path('data/manga.csv'), 5);

        $titlesByName = [];
        $entriesByTitleId = [];

        DB::transaction(function () use ($selwatch, $admin, $animeRows, $mangaRows, &$titlesByName, &$entriesByTitleId) {
            // 1. Seed Appendix A (Anime) in consecutive franchise clusters
            $animeClusters = $this->clusterConsecutive($animeRows);

            foreach ($animeClusters as $cluster) {
                $cursorDate = $this->pickClusterStartDate();

                foreach ($cluster as $idx => $row) {
                    [$name, $format, $episodesRaw, $scoreRaw] = $row;
                    $episodes = is_numeric($episodesRaw) ? (int) $episodesRaw : null;
                    $score = is_numeric($scoreRaw) ? (int) $scoreRaw : null;

                    $title = Title::query()->create([
                        'title' => $name,
                        'slug' => $this->nextUniqueSlug($name),
                        'media_type' => MediaType::Anime,
                        'format' => $format,
                        'publication_status' => PublicationStatus::Completed,
                        'episodes_total' => $episodes,
                        'created_by' => $admin->id,
                    ]);

                    $titlesByName['anime:' . $name] = $title;

                    $completedOn = $idx === 0
                        ? $cursorDate->copy()
                        : $cursorDate->copy()->addDays(mt_rand(1, 3));

                    if ($completedOn->gt(Carbon::create(2026, 11, 29))) {
                        $completedOn = Carbon::create(2026, 11, 29);
                    }
                    $cursorDate = $completedOn->copy();

                    $spanDays = in_array($format, ['Movie', 'Special', 'TV Special', 'Music'], true)
                        ? 0
                        : max(0, (int) ceil(($episodes ?? 1) / 6) - 1);

                    $startedOn = $completedOn->copy()->subDays($spanDays);
                    if ($startedOn->lt(Carbon::create(2025, 1, 1))) {
                        $startedOn = Carbon::create(2025, 1, 1);
                    }
                    $lastProgressAt = $completedOn->copy()->setTime(21, 0);

                    $entry = LibraryEntry::query()->create([
                        'user_id' => $selwatch->id,
                        'title_id' => $title->id,
                        'status' => LibraryStatus::Completed,
                        'episodes_watched' => $episodes ?? 0,
                        'chapters_read' => 0,
                        'volumes_read' => 0,
                        'rating' => $score,
                        'is_favorite' => $score === 10,
                        'started_on' => $startedOn->toDateString(),
                        'completed_on' => $completedOn->toDateString(),
                        'last_progress_at' => $lastProgressAt,
                    ]);

                    $entriesByTitleId[$title->id] = $entry;

                    $this->seedSeriesProgressLogs(
                        $selwatch,
                        $entry,
                        ProgressMetric::Episodes,
                        $episodes ?? 1,
                        $startedOn,
                        $completedOn,
                        in_array($format, ['Movie', 'Special', 'TV Special', 'Music'], true)
                    );

                    ActivityLog::query()->create([
                        'user_id' => $selwatch->id,
                        'action' => 'completed',
                        'subject_type' => $title->getMorphClass(),
                        'subject_id' => $title->id,
                        'description' => "Completed {$title->title}.",
                        'meta' => ['rating' => $score],
                        'created_at' => $lastProgressAt,
                    ]);

                    $this->applyRuleTags($selwatch, $entry, $title);
                }
            }

            // 2. Seed Appendix B (Manga)
            foreach ($mangaRows as $row) {
                [$name, $malIdRaw, $chaptersRaw, $volumesRaw, $scoreRaw] = $row;
                $malId = (int) $malIdRaw;
                $chapters = (int) $chaptersRaw;
                $volumes = (int) $volumesRaw;
                $score = is_numeric($scoreRaw) ? (int) $scoreRaw : null;

                $pubStatus = match ($name) {
                    'Vagabond' => PublicationStatus::Hiatus,
                    'Chainsaw Man' => PublicationStatus::Ongoing,
                    default => PublicationStatus::Completed,
                };

                $title = Title::query()->create([
                    'title' => $name,
                    'slug' => $this->nextUniqueSlug($name),
                    'media_type' => MediaType::Manga,
                    'format' => 'Manga',
                    'publication_status' => $pubStatus,
                    'chapters_total' => $name === 'Chainsaw Man' ? null : $chapters,
                    'volumes_total' => $name === 'Chainsaw Man' ? null : $volumes,
                    'mal_id' => $malId,
                    'mal_kind' => MalKind::Manga,
                    'created_by' => $admin->id,
                ]);

                $titlesByName['manga:' . $name] = $title;

                $completedOn = $this->pickClusterStartDate();
                $spanDays = max(0, (int) ceil($chapters / 12) - 1);
                $startedOn = $completedOn->copy()->subDays($spanDays);
                if ($startedOn->lt(Carbon::create(2025, 1, 1))) {
                    $startedOn = Carbon::create(2025, 1, 1);
                }
                $lastProgressAt = $completedOn->copy()->setTime(21, 0);

                $entry = LibraryEntry::query()->create([
                    'user_id' => $selwatch->id,
                    'title_id' => $title->id,
                    'status' => LibraryStatus::Completed,
                    'episodes_watched' => 0,
                    'chapters_read' => $chapters,
                    'volumes_read' => $volumes,
                    'rating' => $score,
                    'is_favorite' => $score === 10,
                    'started_on' => $startedOn->toDateString(),
                    'completed_on' => $completedOn->toDateString(),
                    'last_progress_at' => $lastProgressAt,
                ]);

                $entriesByTitleId[$title->id] = $entry;

                $this->seedSeriesProgressLogs($selwatch, $entry, ProgressMetric::Chapters, $chapters, $startedOn, $completedOn, false);
                ProgressLog::query()->create([
                    'user_id' => $selwatch->id,
                    'library_entry_id' => $entry->id,
                    'metric' => ProgressMetric::Volumes,
                    'from_value' => 0,
                    'to_value' => $volumes,
                    'logged_at' => $lastProgressAt,
                ]);

                ActivityLog::query()->create([
                    'user_id' => $selwatch->id,
                    'action' => 'completed',
                    'subject_type' => $title->getMorphClass(),
                    'subject_id' => $title->id,
                    'description' => "Completed {$title->title}.",
                    'meta' => ['rating' => $score],
                    'created_at' => $lastProgressAt,
                ]);

                $this->applyRuleTags($selwatch, $entry, $title);
            }

            // 3. Seed 10 Extra Demo-Filler Catalog Titles (Section 7.3)
            $this->seedExtraTitles($selwatch, $admin, $titlesByName, $entriesByTitleId);

            // 4. Seed Franchise & Adaptation Relations (Section 7.3 & 7.4)
            $this->seedRelations($titlesByName);

            // 5. Seed Reviews, Private Journal Entries & Moments (Section 7.4)
            $this->seedJournal($selwatch, $titlesByName, $entriesByTitleId);

            // 6. Seed Public Collections (Section 7.4)
            $this->seedCollections($selwatch, $titlesByName, $entriesByTitleId);

            // 7. Seed 5 Database Notifications for selwatch
            $this->seedNotifications($selwatch, $titlesByName);
        });
    }

    protected function parseCsv(string $path, int $expectedColumns): array
    {
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        $rows = [];

        foreach ($lines as $index => $line) {
            $parts = array_map('trim', explode('|', $line));
            if ($index === 0 && strcasecmp($parts[0] ?? '', 'Title') === 0) {
                continue;
            }
            if (count($parts) >= $expectedColumns) {
                $rows[] = $parts;
            }
        }

        return $rows;
    }

    protected function clusterConsecutive(array $rows): array
    {
        $clusters = [];
        $currentKey = null;

        foreach ($rows as $row) {
            $key = $this->franchiseKey($row[0]);
            if ($currentKey !== null && $key === $currentKey) {
                $clusters[array_key_last($clusters)][] = $row;
            } else {
                $clusters[] = [$row];
                $currentKey = $key;
            }
        }

        return $clusters;
    }

    protected function franchiseKey(string $title): string
    {
        $lower = mb_strtolower($title);
        if (str_contains($lower, 'monogatari')) {
            return 'monogatari';
        }
        if (str_starts_with($lower, 'jojo')) {
            return 'jojo';
        }
        if (str_starts_with($lower, 'kaguya-sama')) {
            return 'kaguya';
        }
        if (str_starts_with($lower, 'kono subarashii')) {
            return 'konosuba';
        }
        if (str_starts_with($lower, 'shingeki no kyojin')) {
            return 'aot';
        }
        if (str_starts_with($lower, 'mushishi')) {
            return 'mushishi';
        }
        if (str_starts_with($lower, 'berserk')) {
            return 'berserk';
        }
        if (str_starts_with($lower, 'violet evergarden')) {
            return 'violet';
        }
        if (str_starts_with($lower, 'yahari ore')) {
            return 'oregairu';
        }
        if (str_starts_with($lower, 'tengen toppa')) {
            return 'ttgl';
        }
        if (str_starts_with($lower, 'kizumonogatari')) {
            return 'kizu';
        }
        if (str_starts_with($lower, '3-gatsu')) {
            return 'sangatsu';
        }

        $clean = preg_replace('/\s*(2nd season|3rd season|part \d+|season \d+|movie.*|:\s.*|\?.*|!+)$/i', '', $lower);

        return trim((string) $clean) ?: $lower;
    }

    protected function pickClusterStartDate(): Carbon
    {
        $in2026 = mt_rand(1, 100) <= 65;

        if ($in2026) {
            $start = Carbon::create(2026, 1, 1);
            $end = Carbon::create(2026, 11, 25);
        } else {
            $start = Carbon::create(2025, 1, 1);
            $end = Carbon::create(2025, 12, 28);
        }

        $days = (int) $start->diffInDays($end);

        return $start->copy()->addDays(mt_rand(0, max(1, $days)));
    }

    protected function seedSeriesProgressLogs(
        User $user,
        LibraryEntry $entry,
        ProgressMetric $metric,
        int $total,
        Carbon $startedOn,
        Carbon $completedOn,
        bool $singleLog
    ): void {
        $total = max(1, $total);

        if ($singleLog || $total <= 2) {
            ProgressLog::query()->create([
                'user_id' => $user->id,
                'library_entry_id' => $entry->id,
                'metric' => $metric,
                'from_value' => 0,
                'to_value' => $total,
                'logged_at' => $completedOn->copy()->setTime(21, 0),
            ]);

            return;
        }

        $steps = mt_rand(2, 4);
        $prev = 0;
        $span = max(1, (int) $startedOn->diffInDays($completedOn));

        for ($i = 1; $i <= $steps; $i++) {
            $target = $i === $steps
                ? $total
                : max($prev + 1, (int) round(($total * $i) / $steps));

            if ($target > $total) {
                $target = $total;
            }
            if ($target <= $prev) {
                continue;
            }

            $dayOffset = $i === $steps ? $span : (int) floor(($span * ($i - 1)) / max(1, $steps - 1));
            $loggedAt = $startedOn->copy()->addDays($dayOffset)->setTime(mt_rand(19, 22), mt_rand(0, 50));

            ProgressLog::query()->create([
                'user_id' => $user->id,
                'library_entry_id' => $entry->id,
                'metric' => $metric,
                'from_value' => $prev,
                'to_value' => $target,
                'logged_at' => $loggedAt,
            ]);

            $prev = $target;
        }
    }

    protected function applyRuleTags(User $user, LibraryEntry $entry, Title $title): void
    {
        $tagNames = [];

        if ($entry->rating === 10) {
            $tagNames[] = 'masterpiece';
        }
        if ($entry->rating !== null && $entry->rating >= 9) {
            $tagNames[] = 'rewatch-worthy';
        }
        if ($title->format === 'Movie') {
            $tagNames[] = 'movie night';
        }
        if ($title->format === 'TV' && ($title->episodes_total ?? 0) >= 24) {
            $tagNames[] = 'marathon';
        }
        if ($entry->rating !== null && $entry->rating <= 3) {
            $tagNames[] = 'regret';
        }

        if (empty($tagNames)) {
            return;
        }

        $ids = [];
        foreach ($tagNames as $name) {
            if (! isset($this->tagCache[$name])) {
                $this->tagCache[$name] = Tag::query()->firstOrCreate([
                    'user_id' => $user->id,
                    'name' => $name,
                ])->id;
            }
            $ids[] = $this->tagCache[$name];
        }

        $entry->tags()->syncWithoutDetaching($ids);
    }

    protected function seedExtraTitles(User $selwatch, User $admin, array &$titlesByName, array &$entriesByTitleId): void
    {
        $extras = [
            [
                'key' => 'anime:Vinland Saga',
                'title' => 'Vinland Saga',
                'media_type' => MediaType::Anime,
                'format' => 'TV',
                'release_year' => 2019,
                'episodes_total' => 24,
                'publication_status' => PublicationStatus::Completed,
                'synopsis' => 'Raised on tales of Vinland, young Thorfinn follows a band of mercenaries across war-torn Europe while seeking vengeance.',
                'genres' => ['Action', 'Adventure', 'Drama', 'Historical'],
                'creators' => [['name' => 'Wit Studio', 'kind' => CreatorKind::Studio]],
                'library' => ['status' => LibraryStatus::Watching, 'episodes' => 10, 'days_ago' => 2],
            ],
            [
                'key' => 'anime:Dandadan',
                'title' => 'Dandadan',
                'media_type' => MediaType::Anime,
                'format' => 'TV',
                'release_year' => 2024,
                'episodes_total' => 12,
                'publication_status' => PublicationStatus::Completed,
                'synopsis' => 'Two high school classmates argue over ghosts and aliens, only to collide head-first with both in chaotic supernatural battles.',
                'genres' => ['Action', 'Comedy', 'Supernatural'],
                'creators' => [['name' => 'Science SARU', 'kind' => CreatorKind::Studio]],
                'library' => ['status' => LibraryStatus::PlanToWatch, 'priority' => PriorityLevel::High],
            ],
            [
                'key' => 'anime:Steins;Gate',
                'title' => 'Steins;Gate',
                'media_type' => MediaType::Anime,
                'format' => 'TV',
                'release_year' => 2011,
                'episodes_total' => 24,
                'publication_status' => PublicationStatus::Completed,
                'synopsis' => 'An eccentric Akihabara lab stumbles upon a way to send messages into the past, triggering dire timeline consequences.',
                'genres' => ['Drama', 'Sci-Fi', 'Suspense'],
                'creators' => [['name' => 'White Fox', 'kind' => CreatorKind::Studio]],
                'library' => ['status' => LibraryStatus::PlanToWatch, 'priority' => PriorityLevel::Medium],
            ],
            [
                'key' => 'anime:Hunter x Hunter (2011)',
                'title' => 'Hunter x Hunter (2011)',
                'media_type' => MediaType::Anime,
                'format' => 'TV',
                'release_year' => 2011,
                'episodes_total' => 148,
                'publication_status' => PublicationStatus::Completed,
                'synopsis' => 'Gon Freecss sets out to become a licensed Hunter and track down the father who left him behind.',
                'genres' => ['Action', 'Adventure', 'Fantasy'],
                'creators' => [['name' => 'Madhouse', 'kind' => CreatorKind::Studio]],
                'library' => ['status' => LibraryStatus::PlanToWatch, 'priority' => PriorityLevel::Low],
            ],
            [
                'key' => 'anime:Fullmetal Alchemist: Brotherhood',
                'title' => 'Fullmetal Alchemist: Brotherhood',
                'media_type' => MediaType::Anime,
                'format' => 'TV',
                'release_year' => 2009,
                'episodes_total' => 64,
                'publication_status' => PublicationStatus::Completed,
                'synopsis' => 'Two alchemist brothers search for the Philosopher\'s Stone to restore what they lost in a forbidden transmutation.',
                'genres' => ['Action', 'Adventure', 'Drama', 'Fantasy'],
                'creators' => [['name' => 'Bones', 'kind' => CreatorKind::Studio]],
                'library' => ['status' => LibraryStatus::OnHold, 'episodes' => 20, 'days_ago' => 18],
            ],
            [
                'key' => 'manga:Berserk',
                'title' => 'Berserk',
                'media_type' => MediaType::Manga,
                'format' => 'Manga',
                'release_year' => 1989,
                'publication_status' => PublicationStatus::Ongoing,
                'synopsis' => 'Brandished with a cursed mark, the lone swordsman Guts fights through a brutal dark-fantasy world of apostles and fate.',
                'genres' => ['Action', 'Adventure', 'Drama', 'Fantasy', 'Horror', 'Seinen'],
                'creators' => [['name' => 'Kentaro Miura', 'kind' => CreatorKind::Author]],
                'library' => ['status' => LibraryStatus::Reading, 'chapters' => 120, 'volumes' => 14, 'days_ago' => 4],
            ],
            [
                'key' => 'manga:Sousou no Frieren',
                'title' => 'Sousou no Frieren',
                'media_type' => MediaType::Manga,
                'format' => 'Manga',
                'release_year' => 2020,
                'publication_status' => PublicationStatus::Ongoing,
                'synopsis' => 'Long after the Demon King\'s defeat, an ageless elf mage retraces her party\'s footsteps to understand the people she traveled with.',
                'genres' => ['Adventure', 'Drama', 'Fantasy'],
                'creators' => [
                    ['name' => 'Kanehito Yamada', 'kind' => CreatorKind::Author],
                    ['name' => 'Tsukasa Abe', 'kind' => CreatorKind::Artist],
                ],
                'library' => ['status' => LibraryStatus::PlanToRead, 'priority' => PriorityLevel::High],
            ],
            [
                'key' => 'manga:Pluto',
                'title' => 'Pluto',
                'media_type' => MediaType::Manga,
                'format' => 'Manga',
                'release_year' => 2003,
                'chapters_total' => 65,
                'volumes_total' => 8,
                'publication_status' => PublicationStatus::Completed,
                'synopsis' => 'Europol detective Gesicht investigates a string of murders targeting the world\'s most advanced robots and their human allies.',
                'genres' => ['Mystery', 'Psychological', 'Sci-Fi', 'Seinen'],
                'creators' => [['name' => 'Naoki Urasawa', 'kind' => CreatorKind::Author]],
                'library' => ['status' => LibraryStatus::PlanToRead, 'priority' => PriorityLevel::Low],
            ],
            [
                'key' => 'manga:Vinland Saga',
                'title' => 'Vinland Saga',
                'media_type' => MediaType::Manga,
                'format' => 'Manga',
                'release_year' => 2005,
                'publication_status' => PublicationStatus::Ongoing,
                'synopsis' => 'Makoto Yukimura\'s historical epic following Thorfinn from battlefield vengeance to the quest for a peaceful land.',
                'genres' => ['Action', 'Adventure', 'Drama', 'Historical', 'Seinen'],
                'creators' => [['name' => 'Makoto Yukimura', 'kind' => CreatorKind::Author]],
                'library' => null,
            ],
            [
                'key' => 'manga:Witch Hat Atelier',
                'title' => 'Witch Hat Atelier',
                'media_type' => MediaType::Manga,
                'format' => 'Manga',
                'release_year' => 2016,
                'publication_status' => PublicationStatus::Ongoing,
                'synopsis' => 'A young girl named Coco discovers magic is drawn with ink and enters a hidden atelier to master the craft.',
                'genres' => ['Adventure', 'Fantasy', 'Seinen'],
                'creators' => [['name' => 'Kamome Shirahama', 'kind' => CreatorKind::Author]],
                'library' => null,
            ],
        ];

        foreach ($extras as $item) {
            $title = Title::query()->create([
                'title' => $item['title'],
                'slug' => $this->nextUniqueSlug($item['title']),
                'media_type' => $item['media_type'],
                'format' => $item['format'],
                'release_year' => $item['release_year'] ?? null,
                'episodes_total' => $item['episodes_total'] ?? null,
                'chapters_total' => $item['chapters_total'] ?? null,
                'volumes_total' => $item['volumes_total'] ?? null,
                'publication_status' => $item['publication_status'],
                'synopsis' => $item['synopsis'] ?? null,
                'created_by' => $admin->id,
            ]);

            $titlesByName[$item['key']] = $title;

            $genreIds = collect($item['genres'] ?? [])
                ->map(fn (string $g) => Genre::query()->firstOrCreate(['slug' => Str::slug($g)], ['name' => $g])->id)
                ->all();
            $title->genres()->sync($genreIds);

            $creatorIds = collect($item['creators'] ?? [])
                ->map(function (array $c) {
                    $slug = Str::slug($c['name'] . '-' . $c['kind']->value);

                    return Creator::query()->firstOrCreate(
                        ['name' => $c['name'], 'kind' => $c['kind']],
                        ['slug' => $slug]
                    )->id;
                })
                ->all();
            $title->creators()->sync($creatorIds);

            if ($item['library'] !== null) {
                $lib = $item['library'];
                $daysAgo = $lib['days_ago'] ?? 0;
                $lastAt = Carbon::create(2026, 11, 29, 21, 0)->subDays($daysAgo);
                $startedOn = $lib['status']->isInProgress() || $lib['status'] === LibraryStatus::OnHold
                    ? $lastAt->copy()->subDays(5)->toDateString()
                    : null;

                $entry = LibraryEntry::query()->create([
                    'user_id' => $selwatch->id,
                    'title_id' => $title->id,
                    'status' => $lib['status'],
                    'episodes_watched' => $lib['episodes'] ?? 0,
                    'chapters_read' => $lib['chapters'] ?? 0,
                    'volumes_read' => $lib['volumes'] ?? 0,
                    'priority' => $lib['priority'] ?? null,
                    'started_on' => $startedOn,
                    'last_progress_at' => $lastAt,
                ]);

                $entriesByTitleId[$title->id] = $entry;

                if (($lib['episodes'] ?? 0) > 0) {
                    ProgressLog::query()->create([
                        'user_id' => $selwatch->id,
                        'library_entry_id' => $entry->id,
                        'metric' => ProgressMetric::Episodes,
                        'from_value' => 0,
                        'to_value' => $lib['episodes'],
                        'logged_at' => $lastAt,
                    ]);
                }

                if (($lib['chapters'] ?? 0) > 0) {
                    ProgressLog::query()->create([
                        'user_id' => $selwatch->id,
                        'library_entry_id' => $entry->id,
                        'metric' => ProgressMetric::Chapters,
                        'from_value' => 0,
                        'to_value' => $lib['chapters'],
                        'logged_at' => $lastAt,
                    ]);
                }
            }
        }
    }

    protected function seedRelations(array $titlesByName): void
    {
        $link = function (string $keyA, string $keyB, RelationType $type) use ($titlesByName): void {
            $a = $titlesByName[$keyA] ?? null;
            $b = $titlesByName[$keyB] ?? null;
            if (! $a || ! $b || $a->id === $b->id) {
                return;
            }
            TitleRelation::query()->firstOrCreate([
                'title_id' => $a->id,
                'related_title_id' => $b->id,
                'relation_type' => $type,
            ]);
        };

        // Adaptations (7.3)
        $link('manga:Berserk', 'anime:Kenpuu Denki Berserk', RelationType::Adaptation);
        $link('manga:Berserk', 'anime:Berserk: Ougon Jidai-hen I - Haou no Tamago', RelationType::Adaptation);
        $link('manga:Sousou no Frieren', 'anime:Sousou no Frieren', RelationType::Adaptation);
        $link('manga:Vinland Saga', 'anime:Vinland Saga', RelationType::Adaptation);

        // Franchise sequel / side_story chains (7.4)
        $link('anime:3-gatsu no Lion', 'anime:3-gatsu no Lion 2nd Season', RelationType::Sequel);
        $link('anime:3-gatsu no Lion', 'anime:3-gatsu no Lion meets Bump of Chicken', RelationType::SideStory);
        $link('anime:Ansatsu Kyoushitsu', 'anime:Ansatsu Kyoushitsu 2nd Season', RelationType::Sequel);
        $link('anime:Berserk: Ougon Jidai-hen I - Haou no Tamago', 'anime:Berserk: Ougon Jidai-hen II - Doldrey Kouryaku', RelationType::Sequel);
        $link('anime:Berserk: Ougon Jidai-hen II - Doldrey Kouryaku', 'anime:Berserk: Ougon Jidai-hen III - Kourin', RelationType::Sequel);
        $link('anime:Bokutachi wa Benkyou ga Dekinai', 'anime:Bokutachi wa Benkyou ga Dekinai!', RelationType::Sequel);
        $link('anime:Chuunibyou demo Koi ga Shitai!', 'anime:Chuunibyou demo Koi ga Shitai! Ren', RelationType::Sequel);
        $link('anime:Cowboy Bebop', 'anime:Cowboy Bebop: Tengoku no Tobira', RelationType::SideStory);

        $link('anime:JoJo no Kimyou na Bouken (TV)', 'anime:JoJo no Kimyou na Bouken Part 3: Stardust Crusaders', RelationType::Sequel);
        $link('anime:JoJo no Kimyou na Bouken Part 3: Stardust Crusaders', 'anime:JoJo no Kimyou na Bouken Part 3: Stardust Crusaders - Egypt-hen', RelationType::Sequel);
        $link('anime:JoJo no Kimyou na Bouken Part 3: Stardust Crusaders - Egypt-hen', 'anime:JoJo no Kimyou na Bouken Part 4: Diamond wa Kudakenai', RelationType::Sequel);
        $link('anime:JoJo no Kimyou na Bouken Part 4: Diamond wa Kudakenai', 'anime:JoJo no Kimyou na Bouken Part 5: Ougon no Kaze', RelationType::Sequel);
        $link('anime:JoJo no Kimyou na Bouken Part 5: Ougon no Kaze', 'anime:JoJo no Kimyou na Bouken Part 6: Stone Ocean', RelationType::Sequel);
        $link('anime:JoJo no Kimyou na Bouken Part 6: Stone Ocean', 'anime:JoJo no Kimyou na Bouken Part 6: Stone Ocean Part 2', RelationType::Sequel);
        $link('anime:JoJo no Kimyou na Bouken Part 6: Stone Ocean Part 2', 'anime:JoJo no Kimyou na Bouken Part 6: Stone Ocean Part 3', RelationType::Sequel);

        $link('anime:K-On!!', 'anime:K-On! Movie', RelationType::SideStory);

        $link('anime:Kaguya-sama wa Kokurasetai: Tensai-tachi no Renai Zunousen', 'anime:Kaguya-sama wa Kokurasetai? Tensai-tachi no Renai Zunousen', RelationType::Sequel);
        $link('anime:Kaguya-sama wa Kokurasetai? Tensai-tachi no Renai Zunousen', 'anime:Kaguya-sama wa Kokurasetai: Ultra Romantic', RelationType::Sequel);
        $link('anime:Kaguya-sama wa Kokurasetai: Ultra Romantic', 'anime:Kaguya-sama wa Kokurasetai: First Kiss wa Owaranai', RelationType::Sequel);

        $link('anime:Kono Subarashii Sekai ni Shukufuku wo!', 'anime:Kono Subarashii Sekai ni Shukufuku wo!: Kono Subarashii Choker ni Shukufuku wo!', RelationType::SideStory);
        $link('anime:Kono Subarashii Sekai ni Shukufuku wo!', 'anime:Kono Subarashii Sekai ni Shukufuku wo! 2', RelationType::Sequel);
        $link('anime:Kono Subarashii Sekai ni Shukufuku wo! 2', 'anime:Kono Subarashii Sekai ni Shukufuku wo! 2: Kono Subarashii Geijutsu ni Shukufuku wo!', RelationType::SideStory);
        $link('anime:Kono Subarashii Sekai ni Shukufuku wo! 2', 'anime:Kono Subarashii Sekai ni Shukufuku wo! Movie: Kurenai Densetsu', RelationType::SideStory);
        $link('anime:Kono Subarashii Sekai ni Shukufuku wo! Movie: Kurenai Densetsu', 'anime:Kono Subarashii Sekai ni Shukufuku wo! 3', RelationType::Sequel);

        $link('anime:Megalo Box', 'anime:Nomad: Megalo Box 2', RelationType::Sequel);
        $link('anime:Mob Psycho 100', 'anime:Mob Psycho 100 II', RelationType::Sequel);

        $link('anime:Kizumonogatari I: Tekketsu-hen', 'anime:Kizumonogatari II: Nekketsu-hen', RelationType::Sequel);
        $link('anime:Kizumonogatari II: Nekketsu-hen', 'anime:Kizumonogatari III: Reiketsu-hen', RelationType::Sequel);
        $link('anime:Kizumonogatari III: Reiketsu-hen', 'anime:Bakemonogatari', RelationType::Sequel);
        $link('anime:Bakemonogatari', 'anime:Nisemonogatari', RelationType::Sequel);
        $link('anime:Nisemonogatari', 'anime:Nekomonogatari: Kuro', RelationType::Sequel);
        $link('anime:Nekomonogatari: Kuro', 'anime:Monogatari Series: Second Season', RelationType::Sequel);
        $link('anime:Monogatari Series: Second Season', 'anime:Hanamonogatari', RelationType::SideStory);
        $link('anime:Monogatari Series: Second Season', 'anime:Tsukimonogatari', RelationType::Sequel);
        $link('anime:Tsukimonogatari', 'anime:Owarimonogatari', RelationType::Sequel);
        $link('anime:Owarimonogatari', 'anime:Koyomimonogatari', RelationType::SideStory);
        $link('anime:Owarimonogatari', 'anime:Owarimonogatari 2nd Season', RelationType::Sequel);
        $link('anime:Owarimonogatari 2nd Season', 'anime:Zoku Owarimonogatari', RelationType::Sequel);

        $link('anime:Mushishi', 'anime:Mushishi: Hihamukage', RelationType::SideStory);
        $link('anime:Mushishi', 'anime:Mushishi Zoku Shou', RelationType::Sequel);
        $link('anime:Mushishi Zoku Shou', 'anime:Mushishi Zoku Shou: Odoro no Michi', RelationType::SideStory);
        $link('anime:Mushishi Zoku Shou', 'anime:Mushishi Zoku Shou 2nd Season', RelationType::Sequel);
        $link('anime:Mushishi Zoku Shou 2nd Season', 'anime:Mushishi Zoku Shou: Suzu no Shizuku', RelationType::Sequel);

        $link('anime:Nisekoi', 'anime:Nisekoi:', RelationType::Sequel);
        $link('anime:One Punch Man', 'anime:One Punch Man 2nd Season', RelationType::Sequel);
        $link('anime:Seishun Buta Yarou wa Bunny Girl Senpai no Yume wo Minai', 'anime:Seishun Buta Yarou wa Yumemiru Shoujo no Yume wo Minai', RelationType::Sequel);

        $link('anime:Shingeki no Kyojin', 'anime:Shingeki no Kyojin Season 2', RelationType::Sequel);
        $link('anime:Shingeki no Kyojin Season 2', 'anime:Shingeki no Kyojin Season 3', RelationType::Sequel);
        $link('anime:Shingeki no Kyojin Season 3', 'anime:Shingeki no Kyojin Season 3 Part 2', RelationType::Sequel);
        $link('anime:Shingeki no Kyojin Season 3 Part 2', 'anime:Shingeki no Kyojin: The Final Season', RelationType::Sequel);
        $link('anime:Shingeki no Kyojin: The Final Season', 'anime:Shingeki no Kyojin: The Final Season Part 2', RelationType::Sequel);
        $link('anime:Shingeki no Kyojin: The Final Season Part 2', 'anime:Shingeki no Kyojin: The Final Season - Kanketsu-hen', RelationType::Sequel);

        $link('anime:Shinseiki Evangelion', 'anime:Shinseiki Evangelion Movie: Air/Magokoro wo, Kimi ni', RelationType::Sequel);
        $link('anime:Sousou no Frieren', 'anime:Sousou no Frieren 2nd Season', RelationType::Sequel);
        $link('anime:Tengen Toppa Gurren Lagann', 'anime:Tengen Toppa Gurren Lagann Movie 1: Gurren-hen', RelationType::SideStory);
        $link('anime:Tengen Toppa Gurren Lagann', 'anime:Tengen Toppa Gurren Lagann Movie 2: Lagann-hen', RelationType::SideStory);

        $link('anime:Violet Evergarden', 'anime:Violet Evergarden: Kitto "Ai" wo Shiru Hi ga Kuru no Darou', RelationType::SideStory);
        $link('anime:Violet Evergarden', 'anime:Violet Evergarden Gaiden: Eien to Jidou Shuki Ningyou', RelationType::SideStory);
        $link('anime:Violet Evergarden', 'anime:Violet Evergarden Movie', RelationType::Sequel);

        $link('anime:Yahari Ore no Seishun Love Comedy wa Machigatteiru.', 'anime:Yahari Ore no Seishun Love Comedy wa Machigatteiru. Zoku', RelationType::Sequel);
        $link('anime:Yahari Ore no Seishun Love Comedy wa Machigatteiru. Zoku', 'anime:Yahari Ore no Seishun Love Comedy wa Machigatteiru. Kan', RelationType::Sequel);
    }

    protected function seedJournal(User $selwatch, array $titlesByName, array $entriesByTitleId): void
    {
        $reviews = [
            ['anime:Eromanga-sensei', 'Completely insufferable from start to finish', 'I kept waiting for a redeeming angle and never found one. The writing leans on cheap gimmicks that made every episode a chore to finish. Easy 1/10 and never revisiting.'],
            ['anime:Kanojo, Okarishimasu', 'Frustratingly spineless pacing', 'Every time it looks like anyone might grow up, the script resets back to zero. I hated how much time this wasted on artificial misunderstandings. Easily one of my least favorite watches.'],
            ['anime:Kiss x Sis', 'Pure regret', 'Nothing about the humor or premise landed for me at all. It felt repetitive and grating from the opening stretch to the end. Definitely stays in the 1/10 vault.'],
            ['anime:Netsuzou TRap', 'Hollow melodrama', 'All tension here feels forced just for shock value, with zero likable dynamics to anchor it. Even at short episode length, it dragged badly.'],
            ['anime:Yosuga no Sora', 'A baffling mess', 'The tone swings wildly and the execution makes it impossible to take seriously. By the final stretch I just wanted it off my watchlist for good.'],
            ['anime:3-gatsu no Lion', 'Warm, aching, and unforgettable', 'Few series capture loneliness and quiet human kindness with this much care. Every quiet scene hits just as hard as the big turning points.'],
            ['anime:Mushishi', 'Pure nocturnal serenity', 'Each episode feels like stepping into misty mountain air for twenty minutes. Nothing rushes, yet every quiet story lingers long after the credits roll.'],
            ['anime:Ping Pong the Animation', 'Kinetic perfection in eleven episodes', 'The expressive animation and razor-sharp character arcs make every match feel deeply personal. Not a single wasted frame across the entire run.'],
            ['anime:Takopii no Genzai', 'Compact and devastating', 'Short enough to finish in one sitting, heavy enough to sit with for days. The contrast in tone makes every turn hit harder.'],
            ['anime:Yojouhan Shinwa Taikei', 'Breathless brilliance', 'The rapid-fire narration and stylized visuals come together into one of the most satisfying payoffs in anime. Every repeat detour pays off cleanly.'],
            ['manga:Kokou no Hito', 'Breathtaking solitude on the page', 'The visual storytelling conveys silence, altitude, and obsession better than dialogue ever could. Easily one of the finest manga I have ever read.'],
            ['anime:Cowboy Bebop', 'Effortlessly cool and bittersweet', 'The soundtrack, atmosphere, and episodic rhythm hold up effortlessly. Even the quiet filler episodes leave a lasting ache when the finale arrives.'],
            ['anime:Monster', 'Patient, chilling craftsmanship', 'Seventy-four episodes fly by because every side character feels fully lived-in. A masterclass in slow-burn psychological tension.'],
            ['anime:Koe no Katachi', 'Quietly devastating and earnest', 'The visual framing of isolation and guilt hits hard without ever feeling preachy. Easily one of my highest-rated films.'],
            ['manga:Oyasumi Punpun', 'Unflinching and haunting', 'It hurts to read at times because the emotional honesty never blinks. Sticks in your head long after you close the final chapter.'],
            ['anime:Sousou no Frieren', 'Gentle reflection on time and memory', 'Instead of rushing toward spectacle, it slows down to let small moments breathe. Gorgeous music and pacing throughout.'],
        ];

        foreach ($reviews as [$key, $heading, $body]) {
            $title = $titlesByName[$key] ?? null;
            if (! $title) {
                continue;
            }
            $entry = $entriesByTitleId[$title->id] ?? null;
            $start = $entry?->started_on ? Carbon::parse($entry->started_on) : Carbon::create(2026, 5, 1);
            $end = $entry?->completed_on ? Carbon::parse($entry->completed_on)->addDays(3) : $start->copy()->addDays(5);
            if ($end->gt(Carbon::create(2026, 11, 29))) {
                $end = Carbon::create(2026, 11, 29);
            }
            $span = max(0, (int) $start->diffInDays($end));
            $entryDate = $start->copy()->addDays(mt_rand(0, $span));

            JournalEntry::query()->create([
                'user_id' => $selwatch->id,
                'title_id' => $title->id,
                'kind' => JournalKind::Review,
                'heading' => $heading,
                'body' => $body,
                'rating' => $entry?->rating,
                'contains_spoilers' => false,
                'is_public' => true,
                'entry_date' => $entryDate->toDateString(),
            ]);
        }

        // 3 private journal entries + 2 moments
        $extras = [
            [
                'kind' => JournalKind::Journal,
                'title_key' => 'anime:Vinland Saga',
                'heading' => 'Mid-season check-in on Vinland Saga',
                'body' => 'Ten episodes in and the pacing already feels deliberate and grounded. Looking forward to finishing the rest over the weekend.',
                'days_ago' => 2,
            ],
            [
                'kind' => JournalKind::Journal,
                'title_key' => 'manga:Berserk',
                'heading' => 'Reading pace notes around chapter 120',
                'body' => 'Taking my time with the artwork rather than binging chapters too quickly. Every two-page spread deserves a pause.',
                'days_ago' => 4,
            ],
            [
                'kind' => JournalKind::Journal,
                'title_key' => null,
                'heading' => '2026 Backlog Strategy',
                'body' => 'Alternating long drama series with shorter 12-episode comedies has kept burnout away all year.',
                'days_ago' => 14,
            ],
            [
                'kind' => JournalKind::Moment,
                'title_key' => 'anime:Mushishi',
                'heading' => 'Late-night rain rewatch',
                'body' => 'Put on a random Mushishi episode during a storm outside and it was pure calm.',
                'days_ago' => 9,
            ],
            [
                'kind' => JournalKind::Moment,
                'title_key' => 'anime:Ping Pong the Animation',
                'heading' => 'Favorite sports soundtrack drop',
                'body' => 'Still replay the match themes whenever I need focus while coding.',
                'days_ago' => 21,
            ],
        ];

        foreach ($extras as $item) {
            $title = $item['title_key'] ? ($titlesByName[$item['title_key']] ?? null) : null;
            JournalEntry::query()->create([
                'user_id' => $selwatch->id,
                'title_id' => $title?->id,
                'kind' => $item['kind'],
                'heading' => $item['heading'],
                'body' => $item['body'],
                'rating' => null,
                'contains_spoilers' => false,
                'is_public' => false,
                'entry_date' => Carbon::create(2026, 11, 29)->subDays($item['days_ago'])->toDateString(),
            ]);
        }
    }

    protected function seedCollections(User $selwatch, array $titlesByName, array $entriesByTitleId): void
    {
        $score10Ids = collect($entriesByTitleId)
            ->filter(fn (LibraryEntry $e) => $e->rating === 10)
            ->pluck('title_id')
            ->values()
            ->all();

        $lowScoreIds = collect($entriesByTitleId)
            ->filter(fn (LibraryEntry $e) => $e->rating !== null && $e->rating <= 3)
            ->pluck('title_id')
            ->values()
            ->all();

        $resolveKeys = function (array $keys) use ($titlesByName): array {
            return collect($keys)
                ->map(fn (string $k) => $titlesByName[$k]?->id)
                ->filter()
                ->values()
                ->all();
        };

        $definitions = [
            [
                'name' => 'All-Time Favorites',
                'description' => 'Every 10/10 masterpiece in my personal library.',
                'title_ids' => $score10Ids,
            ],
            [
                'name' => 'Comfort Anime',
                'description' => 'Warm, funny, and restorative shows I can revisit anytime.',
                'title_ids' => $resolveKeys([
                    'anime:K-On!!',
                    'anime:Grand Blue',
                    'anime:Bocchi the Rock!',
                    'anime:Danshi Koukousei no Nichijou',
                    'anime:Sora yori mo Tooi Basho',
                    'anime:Kono Subarashii Sekai ni Shukufuku wo!',
                    'anime:Mushishi',
                ]),
            ],
            [
                'name' => 'Psychological Favorites',
                'description' => 'Tense character studies, surreal mysteries, and slow-burn thrillers.',
                'title_ids' => $resolveKeys([
                    'anime:Monster',
                    'anime:Serial Experiments Lain',
                    'anime:Perfect Blue',
                    'anime:Ergo Proxy',
                    'anime:Death Note',
                    'manga:Oyasumi Punpun',
                ]),
            ],
            [
                'name' => "Best Manga I've Read",
                'description' => 'Standout manga series that define the medium for me.',
                'title_ids' => $resolveKeys([
                    'manga:Kokou no Hito',
                    'manga:Oyasumi Punpun',
                    'manga:Vagabond',
                    'manga:JoJo no Kimyou na Bouken Part 7: Steel Ball Run',
                ]),
            ],
            [
                'name' => 'Never Again',
                'description' => 'Everything scored 3 or lower — kept here as a warning to future me.',
                'title_ids' => $lowScoreIds,
            ],
        ];

        foreach ($definitions as $def) {
            $collection = Collection::query()->create([
                'user_id' => $selwatch->id,
                'name' => $def['name'],
                'slug' => Str::slug($def['name']),
                'description' => $def['description'],
                'is_public' => true,
            ]);

            $attach = [];
            foreach (array_values(array_unique($def['title_ids'])) as $pos => $tid) {
                $attach[$tid] = ['position' => $pos, 'added_at' => now()];
            }
            if (! empty($attach)) {
                $collection->titles()->attach($attach);
            }
        }
    }

    protected function seedNotifications(User $selwatch, array $titlesByName): void
    {
        $selwatch->notify(new YomikaNotification(
            title: 'Welcome to YOMIKA',
            message: 'Your personal anime and manga library is loaded with 168+ catalog titles.',
            category: 'account',
            actionUrl: route('library.index'),
        ));

        $frieren = $titlesByName['anime:Sousou no Frieren'] ?? null;
        $selwatch->notify(new YomikaNotification(
            title: 'Title Completed!',
            message: 'You finished Sousou no Frieren with a 9/10 rating.',
            category: 'completions',
            actionUrl: $frieren ? route('catalog.show', $frieren->slug) : route('library.index'),
        ));

        $kokou = $titlesByName['manga:Kokou no Hito'] ?? null;
        $selwatch->notify(new YomikaNotification(
            title: 'Title Completed!',
            message: 'You finished Kokou no Hito and tagged it as a masterpiece.',
            category: 'completions',
            actionUrl: $kokou ? route('catalog.show', $kokou->slug) : route('library.index'),
        ));

        $selwatch->notify(new YomikaNotification(
            title: '2026 Yearbook Ready',
            message: 'Explore your annual viewing & reading stats inside your 2026 Yearbook.',
            category: 'announcements',
            actionUrl: route('yearbook.show', ['year' => 2026]),
        ));

        $selwatch->notify(new YomikaNotification(
            title: 'Tip: Customize Your Glass',
            message: 'Open Settings -> Appearance to tune blur, tint, text contrast, and wallpapers.',
            category: 'announcements',
            actionUrl: route('settings.edit', ['tab' => 'appearance']),
        ));
    }

    protected function nextUniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'title';
        $slug = $base;
        $counter = 2;

        while (isset($this->usedSlugs[$slug]) || Title::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        $this->usedSlugs[$slug] = true;

        return $slug;
    }
}
