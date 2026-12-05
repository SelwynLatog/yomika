<?php

namespace Database\Seeders;

use App\Enums\JournalKind;
use App\Enums\LibraryStatus;
use App\Enums\LoanStatus;
use App\Enums\MediaType;
use App\Enums\PriorityLevel;
use App\Enums\ProgressMetric;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Enums\VolumeCondition;
use App\Models\ActivityLog;
use App\Models\Collection as TitleCollection;
use App\Models\JournalEntry;
use App\Models\LibraryEntry;
use App\Models\PhysicalVolume;
use App\Models\ProgressLog;
use App\Models\Report;
use App\Models\Tag;
use App\Models\Title;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * A simulated community read from database/data/community.json: each member tracks, rates, reviews,
 * collects titles and follows other members according to the tastes in that file, with a year of dated
 * history behind it. Members that already exist are skipped, and every member uses a fixed random seed,
 * so reseeding is safe.
 */
class CommunitySeeder extends Seeder
{
    /** @var array<string, array{int, int}> */
    private const ENTRY_COUNTS = ['light' => [12, 22], 'regular' => [28, 45], 'heavy' => [55, 90]];

    /** @var array<string, float> */
    private const CRITIC_BIAS = ['harsh' => -1.4, 'balanced' => 0.0, 'generous' => 1.0];

    /** @var array<string, float> */
    private const REVIEW_CHANCE = ['light' => 0.18, 'regular' => 0.28, 'heavy' => 0.38];

    /** Days between sign-ins, by activity level. @var array<string, array{int, int}> */
    private const LOGIN_GAP_DAYS = ['light' => [8, 20], 'regular' => [4, 9], 'heavy' => [1, 4]];

    private const TAGS = ['comfort', 'rewatch', 'hidden gem', 'binge', 'recommend'];

    /** @var array<string, array<string, array<int, string>>> */
    private const REVIEWS = [
        'positive' => [
            'heading' => ['{title} earned every bit of the hype', 'An instant favourite', "I didn't want {title} to end", 'Comfort, craft, and a perfect ending', 'This is why I keep tracking things', 'Recommending this to everyone I know'],
            'opening' => ['I went into {title} expecting a quick {medium} for the weekend, and it became the thing I recommend to everyone.', "Finished {title} last night and I'm still thinking about the final {unit}s.", 'I had heard about {title} for years, and it was still better than people said.', 'It is rare for a {medium} to get the pacing this right from start to finish.'],
            'middle' => ['The {genre} side of it is handled with real care, and the cast feels like people rather than archetypes.', 'Every {unit} moves something forward, and the quiet moments land as hard as the big ones.', 'The {craft} does half the storytelling on its own.', 'It trusts you to keep up, and that makes the payoffs feel earned.'],
            'closing' => ['Easy recommendation.', 'Already planning a {re}.', 'If you like {genre}, start here.', 'Straight onto my favourites.'],
        ],
        'mixed' => [
            'heading' => ['Good, not great', '{title} had a strong start', 'Worth it for the highs', 'Uneven but memorable', 'I wanted to love this more'],
            'opening' => ['{title} has moments that are genuinely great, and stretches where I was counting the {unit}s left.', 'I liked more of {title} than I disliked, but it took some effort.', '{title} is a {medium} I respect more than I enjoy.'],
            'middle' => ['The {genre} elements work best; the rest feels like filler around them.', 'The middle third drags, though the ending mostly makes up for it.', 'Great {craft}, thinner characters.', 'Some arcs hit, some just stopped.'],
            'closing' => ['Worth a try if the premise grabs you.', "I probably won't {re} it, but I'm glad I finished it.", 'Solid, just not a favourite.'],
        ],
        'negative' => [
            'heading' => ['{title} lost me halfway', 'Not for me', 'Great premise, frustrating execution', 'I gave it a fair chance', "Dropped, and I don't regret it"],
            'opening' => ['I really wanted to like {title}.', 'I gave {title} a fair shot, but it never clicked for me.', 'On paper {title} is exactly my kind of {medium}.'],
            'middle' => ['The pacing kept stalling, and the characters made choices that only served the plot.', 'The {craft} is fine, but the story never commits to anything.', 'Too much setup for too little payoff.'],
            'closing' => ["Maybe it gets better later, but I'm out.", 'Not for me, though I can see why others like it.', "I'd point people somewhere else."],
        ],
        'spam' => [
            'heading' => ['Watch {title} cheaper!!!', 'BEST DEALS on {title}'],
            'opening' => ['Why pay full price for {title}? Streaming keys 90% off, DM me now.', 'Get every season of {title} for almost nothing, limited offer!!!'],
            'middle' => ['Trusted seller, 1000+ happy customers.'],
            'closing' => ['Message me for the link.'],
        ],
    ];

    /** @var array<string, array<int, string>> */
    private const NOTES = [
        'journal' => ['Notes on {title}, {unit} {n}', 'Halfway through {title}', 'Why I paused {title}'],
        'journal_body' => ['Keeping a few notes so I remember how this felt the first time. The {genre} parts are carrying it for me so far.', 'Not sure where this is going yet, which is half the fun. Writing down my guesses to check later.', 'Took a break because life got busy, not because of the {medium}. Coming back to it soon.'],
        'moment' => ['That scene in {title}', '{unit} {n} of {title}'],
        'moment_body' => ['Paused on {unit} {n} just to sit with it for a minute.', 'The {craft} in this {unit} is ridiculous. Rewound it twice.', 'Did not expect to laugh that hard at {unit} {n}.'],
    ];

    /** @var array<int, array{string, string}> */
    private const COLLECTIONS = [
        ['{genre} picks I keep recommending', 'The {genre} titles I would hand to a friend first.'],
        ['My {genre} shelf, ranked-ish', 'Loosely in order of how often I think about them.'],
        ['Weekend {genre} marathon', 'Clear a Saturday. You will not regret it.'],
        ['Where to start with {genre}', 'A gentle on-ramp for anyone curious about {genre}.'],
    ];

    /** @var array<int, array<string, mixed>> */
    private array $activity = [];

    public function run(): void
    {
        $community = json_decode(File::get(database_path('data/community.json')), true);
        $titles = Title::query()->with('genres:id,name')->get();

        if ($titles->isEmpty()) {
            return;
        }

        $seeded = collect();

        foreach ($community['members'] as $persona) {
            if (User::query()->where('username', $persona['username'])->exists()) {
                continue;
            }

            mt_srand(crc32($persona['username']));
            $seeded->push(DB::transaction(fn () => $this->seedMember($persona, $community['password'], $titles)));
        }

        if ($seeded->isNotEmpty()) {
            mt_srand(crc32('community-reports'));
            $this->seedReports($seeded);
            mt_srand(crc32('community-follows'));
            $this->seedFollows($seeded, collect($community['members'])->keyBy('username'));
        }

        foreach (array_chunk($this->activity, 500) as $rows) {
            ActivityLog::query()->insert($rows);
        }

        mt_srand();
    }

    /**
     * @param  array<string, mixed>  $persona
     * @param  Collection<int, Title>  $titles
     */
    private function seedMember(array $persona, string $password, Collection $titles): User
    {
        $joinedAt = CarbonImmutable::now()->subMonths($persona['joined_months_ago'])->subDays(mt_rand(0, 20))->setTime(mt_rand(8, 22), mt_rand(0, 59));
        $suspended = $persona['suspended'] ?? false;

        $user = User::query()->forceCreate([
            'name' => $persona['name'],
            'username' => $persona['username'],
            'email' => $persona['email'],
            'email_verified_at' => $joinedAt,
            'password' => $password,
            'role' => UserRole::User,
            'bio' => $persona['bio'],
            'is_suspended' => $suspended,
            'last_login_at' => $suspended ? $joinedAt : CarbonImmutable::now()->subHours(mt_rand(1, 240)),
            'created_at' => $joinedAt,
            'updated_at' => $joinedAt,
        ]);
        $this->log($user, 'registered', 'Created a YOMIKA account.', $joinedAt, $user);
        $this->seedLogins($user, $persona['activity'], $joinedAt, $suspended);

        $entries = $this->seedLibrary($user, $persona, $titles, $joinedAt);
        $this->seedJournal($user, $persona, $entries, $suspended);

        if (! $suspended) {
            $this->seedCollections($user, $persona, $entries);
            $this->seedShelf($user, $persona, $entries);
            $this->seedTags($user, $entries);
        }

        return $user;
    }

    private function seedLogins(User $user, string $activity, CarbonImmutable $joinedAt, bool $suspended): void
    {
        if ($suspended) {
            return;
        }

        [$min, $max] = self::LOGIN_GAP_DAYS[$activity];
        for ($at = $joinedAt->addDays(mt_rand($min, $max)); $at->isPast(); $at = $at->addDays(mt_rand($min, $max))->setTime(mt_rand(7, 23), mt_rand(0, 59))) {
            $this->log($user, 'login', 'Signed in to YOMIKA.', $at);
        }
    }

    /**
     * Titles that suit the member, weighted towards loved genres; avoided genres never appear.
     *
     * @param  array<string, mixed>  $persona
     * @param  Collection<int, Title>  $titles
     * @return Collection<int, LibraryEntry>
     */
    private function seedLibrary(User $user, array $persona, Collection $titles, CarbonImmutable $joinedAt): Collection
    {
        $loves = collect($persona['loves']);
        $avoids = collect($persona['avoids']);
        [$min, $max] = self::ENTRY_COUNTS[$persona['activity']];

        $picked = $titles
            ->filter(fn (Title $title) => in_array($persona['prefers'], ['both', $title->media_type->value], true))
            ->reject(fn (Title $title) => $title->genres->pluck('name')->intersect($avoids)->isNotEmpty())
            ->map(fn (Title $title) => ['title' => $title, 'affinity' => min(3, $title->genres->pluck('name')->intersect($loves)->count())])
            ->sortByDesc(fn (array $c) => $this->random() ** (1 / (1 + 3 * $c['affinity'])))
            ->take(mt_rand($min, $max));

        if ($persona['suspended'] ?? false) {
            $picked = $picked->take(2);
        }

        return $picked->map(fn (array $c) => $this->seedEntry($user, $persona, $c['title'], $c['affinity'], $joinedAt))->values();
    }

    /**
     * @param  array<string, mixed>  $persona
     */
    private function seedEntry(User $user, array $persona, Title $title, int $affinity, CarbonImmutable $joinedAt): LibraryEntry
    {
        $isAnime = $title->media_type === MediaType::Anime;
        $total = $isAnime ? $title->episodes_total : $title->chapters_total;
        $addedAt = $this->between($joinedAt, CarbonImmutable::now()->subHours(2));

        $roll = $this->random();
        $status = match (true) {
            $roll < 0.46 && $total => LibraryStatus::Completed,
            $roll < 0.64 => $isAnime ? LibraryStatus::Watching : LibraryStatus::Reading,
            $roll < 0.84 => $isAnime ? LibraryStatus::PlanToWatch : LibraryStatus::PlanToRead,
            $roll < 0.92 => LibraryStatus::OnHold,
            default => LibraryStatus::Dropped,
        };
        $isPlanned = in_array($status, [LibraryStatus::PlanToWatch, LibraryStatus::PlanToRead], true);

        $progress = match (true) {
            $status === LibraryStatus::Completed => $total,
            $isPlanned => 0,
            $total !== null && $total > 1 => mt_rand(1, max(1, (int) floor($total * ($status === LibraryStatus::Dropped ? 0.4 : 0.85)))),
            default => mt_rand(1, 40),
        };

        $startedAt = $isPlanned ? null : $addedAt;
        $finishedAt = null;
        if ($status === LibraryStatus::Completed) {
            $estimate = $startedAt->addDays(mt_rand(3, 10) + (int) ($total / ($isAnime ? 3 : 8)));
            $finishedAt = $estimate->isPast() ? $estimate : $this->between($startedAt, CarbonImmutable::now()->subHour());
        }
        $lastProgressAt = $progress > 0 ? ($finishedAt ?? $this->between($startedAt, CarbonImmutable::now()->subHour())) : null;

        $rating = null;
        if ($status === LibraryStatus::Completed || $status === LibraryStatus::Dropped || ($progress > 0 && $this->chance(0.35))) {
            $score = 6.6 + 0.7 * $affinity + self::CRITIC_BIAS[$persona['critic']] + 1.3 * $this->gaussian() - ($status === LibraryStatus::Dropped ? 2.5 : 0);
            $rating = max(1, min(10, (int) round($score)));
        }

        $entry = LibraryEntry::query()->forceCreate([
            'user_id' => $user->id,
            'title_id' => $title->id,
            'status' => $status,
            'episodes_watched' => $isAnime ? $progress : 0,
            'chapters_read' => $isAnime ? 0 : $progress,
            'volumes_read' => ! $isAnime && $status === LibraryStatus::Completed ? (int) $title->volumes_total : 0,
            'rating' => $rating,
            'is_favorite' => $rating !== null && $rating >= 9 && $this->chance(0.6),
            'priority' => $isPlanned && $this->chance(0.7) ? PriorityLevel::cases()[mt_rand(0, 2)] : null,
            'started_on' => $startedAt?->toDateString(),
            'completed_on' => $finishedAt?->toDateString(),
            'last_progress_at' => $lastProgressAt,
            'created_at' => $addedAt,
            'updated_at' => $lastProgressAt ?? $addedAt,
        ]);
        $entry->setRelation('title', $title);

        $this->log($user, 'library_added', "Added {$title->title} to library.", $addedAt, $title);
        if ($progress > 0) {
            $this->seedProgressLogs($user, $entry, $isAnime ? ProgressMetric::Episodes : ProgressMetric::Chapters, $progress, $startedAt, $lastProgressAt);
        }
        if ($finishedAt) {
            $this->log($user, 'completed', "Completed {$title->title}.", $finishedAt, $title);
        }

        return $entry;
    }

    private function seedProgressLogs(User $user, LibraryEntry $entry, ProgressMetric $metric, int $progress, CarbonImmutable $from, CarbonImmutable $to): void
    {
        $steps = min($progress, mt_rand(1, 4));
        $previous = 0;
        $rows = [];

        for ($step = 1; $step <= $steps; $step++) {
            $value = $step === $steps ? $progress : max($previous + 1, (int) round($progress * $step / $steps));
            $at = $step === $steps ? $to : $this->between($from, $to);
            $rows[] = ['user_id' => $user->id, 'library_entry_id' => $entry->id, 'metric' => $metric->value, 'from_value' => $previous, 'to_value' => $value, 'logged_at' => $at];
            $previous = $value;
        }

        ProgressLog::query()->insert($rows);
        $this->log($user, 'progress_updated', "Updated progress on {$entry->title->title}.", $to, $entry->title);
    }

    /**
     * Public reviews of finished titles, plus a few private journal notes and moments.
     *
     * @param  array<string, mixed>  $persona
     * @param  Collection<int, LibraryEntry>  $entries
     */
    private function seedJournal(User $user, array $persona, Collection $entries, bool $suspended): void
    {
        $reviewable = $entries->filter(fn (LibraryEntry $e) => $e->rating !== null && in_array($e->status, [LibraryStatus::Completed, LibraryStatus::Dropped], true));
        $reviewed = $suspended
            ? $entries
            : $reviewable->filter(fn () => $this->chance(self::REVIEW_CHANCE[$persona['activity']]))->whenEmpty(fn () => $reviewable->take(1));

        foreach ($reviewed as $entry) {
            $sentiment = match (true) {
                $suspended => 'spam',
                $entry->rating >= 8 => 'positive',
                $entry->rating >= 5 => 'mixed',
                default => 'negative',
            };
            $bank = self::REVIEWS[$sentiment];
            $doneAt = $suspended ? CarbonImmutable::parse($user->created_at)->addHours(mt_rand(1, 30)) : CarbonImmutable::parse($entry->last_progress_at);
            $writtenAt = $this->between($doneAt, $this->min($doneAt->addDays(4), CarbonImmutable::now()->subMinutes(30)));

            $review = $this->writeJournal($user, $entry, JournalKind::Review, $this->fill($this->pick($bank['heading']), $entry), $this->fill(implode(' ', [$this->pick($bank['opening']), $this->pick($bank['middle']), $this->pick($bank['closing'])]), $entry), $writtenAt, [
                'rating' => $suspended ? 10 : $entry->rating,
                'contains_spoilers' => ! $suspended && $this->chance(0.12),
                'is_public' => $suspended || $this->chance(0.9),
            ]);
            $this->log($user, 'journal_created', "Published a review of {$entry->title->title}.", $writtenAt, $review);
        }

        if ($suspended || $persona['activity'] === 'light') {
            return;
        }

        $started = $entries->filter(fn (LibraryEntry $e) => $e->last_progress_at !== null)->shuffle(mt_rand())->take(mt_rand(2, 5));
        foreach ($started as $entry) {
            $isMoment = $this->chance(0.4);
            $writtenAt = CarbonImmutable::parse($entry->last_progress_at);
            $this->writeJournal(
                $user,
                $entry,
                $isMoment ? JournalKind::Moment : JournalKind::Journal,
                $this->fill($this->pick(self::NOTES[$isMoment ? 'moment' : 'journal']), $entry),
                $this->fill($this->pick(self::NOTES[$isMoment ? 'moment_body' : 'journal_body']), $entry),
                $writtenAt,
                ['is_public' => false],
            );
            $this->log($user, 'journal_created', "Wrote a journal entry about {$entry->title->title}.", $writtenAt);
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function writeJournal(User $user, LibraryEntry $entry, JournalKind $kind, string $heading, string $body, CarbonImmutable $at, array $attributes): JournalEntry
    {
        return JournalEntry::query()->forceCreate([
            'user_id' => $user->id,
            'title_id' => $entry->title_id,
            'kind' => $kind,
            'heading' => $heading,
            'body' => $body,
            'entry_date' => $at->toDateString(),
            'created_at' => $at,
            'updated_at' => $at,
            ...$attributes,
        ]);
    }

    /**
     * Themed collections built from the member's well-rated titles in a genre they love.
     *
     * @param  array<string, mixed>  $persona
     * @param  Collection<int, LibraryEntry>  $entries
     */
    private function seedCollections(User $user, array $persona, Collection $entries): void
    {
        $count = ['light' => 1, 'regular' => 2, 'heavy' => 3][$persona['activity']];

        foreach (array_slice($persona['loves'], 0, $count) as $genre) {
            $titles = $entries
                ->filter(fn (LibraryEntry $e) => ($e->rating ?? 0) >= 7 && $e->title->genres->contains('name', $genre))
                ->sortByDesc('rating')
                ->take(mt_rand(4, 10))
                ->pluck('title');

            if ($titles->count() < 3) {
                continue;
            }

            [$name, $description] = self::COLLECTIONS[mt_rand(0, count(self::COLLECTIONS) - 1)];
            $name = str_replace('{genre}', $genre, $name);
            $createdAt = CarbonImmutable::parse($entries->max('updated_at'))->subDays(mt_rand(0, 30));

            $collection = TitleCollection::query()->forceCreate([
                'user_id' => $user->id,
                'name' => $name,
                'slug' => TitleCollection::uniqueSlug($name),
                'description' => str_replace('{genre}', $genre, $description),
                'is_public' => $this->chance(0.85),
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
            $collection->titles()->attach($titles->values()->mapWithKeys(fn (Title $t, int $i) => [$t->id => ['position' => $i, 'added_at' => $createdAt]])->all());

            $this->log($user, 'collection_created', "Created collection \"{$name}\".", $createdAt, $collection);
        }
    }

    /**
     * Manga readers who track heavily also keep a physical shelf: the first volumes of a few series.
     *
     * @param  array<string, mixed>  $persona
     * @param  Collection<int, LibraryEntry>  $entries
     */
    private function seedShelf(User $user, array $persona, Collection $entries): void
    {
        if ($persona['prefers'] !== 'manga' || $persona['activity'] === 'light') {
            return;
        }

        $series = $entries->filter(fn (LibraryEntry $e) => $e->title->volumes_total && ($e->rating ?? 0) >= 7)->take(mt_rand(2, 4));

        foreach ($series as $entry) {
            $lentVolume = $this->chance(0.4) ? 1 : null;
            foreach (range(1, min($entry->title->volumes_total, mt_rand(3, 12))) as $number) {
                $boughtOn = CarbonImmutable::parse($entry->created_at)->addDays($number * mt_rand(3, 12));
                PhysicalVolume::query()->forceCreate([
                    'user_id' => $user->id,
                    'title_id' => $entry->title_id,
                    'volume_number' => $number,
                    'edition' => 'Standard',
                    'purchase_date' => $this->min($boughtOn, CarbonImmutable::now())->toDateString(),
                    'price' => mt_rand(899, 1499) / 100,
                    'condition' => [VolumeCondition::Mint, VolumeCondition::NearMint, VolumeCondition::Good][mt_rand(0, 2)],
                    'loan_status' => $number === $lentVolume ? LoanStatus::Lent : LoanStatus::Owned,
                    'counterparty_name' => $number === $lentVolume ? 'A friend from book club' : null,
                    'loan_date' => $number === $lentVolume ? CarbonImmutable::now()->subDays(mt_rand(3, 40))->toDateString() : null,
                ]);
            }
        }
    }

    /**
     * @param  Collection<int, LibraryEntry>  $entries
     */
    private function seedTags(User $user, Collection $entries): void
    {
        $tagged = $entries->filter(fn (LibraryEntry $e) => $e->rating !== null && $this->chance(0.2));

        if ($tagged->isEmpty()) {
            return;
        }

        $tags = collect(self::TAGS)->mapWithKeys(fn (string $name) => [$name => Tag::query()->create(['user_id' => $user->id, 'name' => $name])->id]);
        foreach ($tagged as $entry) {
            $entry->tags()->attach($tags->random(mt_rand(1, 2))->all());
        }
    }

    /**
     * Members report the spam account's reviews and a couple of unmarked spoilers; the admin has
     * already handled some of them, so the moderation queue shows both open and closed reports.
     *
     * @param  Collection<int, User>  $members
     */
    private function seedReports(Collection $members): void
    {
        $admin = User::query()->where('role', UserRole::Admin)->orderBy('id')->first();
        $reporters = $members->where('is_suspended', false)->values();
        $spam = JournalEntry::query()->whereIn('user_id', $members->where('is_suspended', true)->pluck('id'))->get();
        $spoilers = JournalEntry::query()->whereIn('user_id', $reporters->pluck('id'))->publicReviews()->where('contains_spoilers', false)->inRandomOrder(mt_rand())->limit(3)->get();

        $cases = $spam->map(fn (JournalEntry $review, int $i) => [$review, 'Spam: advertising streaming keys in a review.', $i === 0 ? ReportStatus::Resolved : ReportStatus::Open, 'Spam account suspended.'])
            ->merge($spoilers->map(fn (JournalEntry $review, int $i) => [$review, 'Unmarked spoilers for the ending in the second sentence.', $i === 0 ? ReportStatus::Dismissed : ReportStatus::Open, 'Reviewed: no ending spoilers found.']));

        foreach ($cases as [$review, $reason, $status, $note]) {
            if ($status === ReportStatus::Resolved) {
                $review->update(['is_public' => false]);
            }

            $reporter = $reporters->where('id', '!=', $review->user_id)->random();
            $reportedAt = $this->min(CarbonImmutable::parse($review->created_at)->addHours(mt_rand(2, 48)), CarbonImmutable::now()->subMinutes(20));
            $handled = $status !== ReportStatus::Open && $admin;

            Report::query()->forceCreate([
                'reporter_id' => $reporter->id,
                'reportable_type' => $review->getMorphClass(),
                'reportable_id' => $review->id,
                'reason' => $reason,
                'status' => $handled ? $status : ReportStatus::Open,
                'resolved_by' => $handled ? $admin->id : null,
                'resolved_at' => $handled ? $reportedAt->addHours(6) : null,
                'resolution_note' => $handled ? $note : null,
                'created_at' => $reportedAt,
                'updated_at' => $reportedAt,
            ]);
            $this->log($reporter, 'report_submitted', "Reported a review of {$review->title?->title}.", $reportedAt, $review);
        }
    }

    /**
     * Each new member follows a handful of others, mostly people who love the same genres.
     *
     * @param  Collection<int, User>  $members
     * @param  Collection<string, array<string, mixed>>  $personas
     */
    private function seedFollows(Collection $members, Collection $personas): void
    {
        $community = User::query()->whereIn('username', $personas->keys())->where('is_suspended', false)->get();
        $rows = [];

        foreach ($members->where('is_suspended', false) as $member) {
            $loves = $personas[$member->username]['loves'];
            $followed = $community
                ->where('id', '!=', $member->id)
                ->sortByDesc(fn (User $other) => count(array_intersect($loves, $personas[$other->username]['loves'])) + $this->random() * 2)
                ->take(mt_rand(3, 8));

            foreach ($followed as $other) {
                $since = $this->between(CarbonImmutable::parse(max($member->created_at, $other->created_at)), CarbonImmutable::now()->subHour());
                $rows[] = ['follower_id' => $member->id, 'followed_id' => $other->id, 'created_at' => $since];
                $this->log($member, 'user_followed', "Followed @{$other->username}.", $since, $other);
            }
        }

        DB::table('follows')->insertOrIgnore($rows);
    }

    private function fill(string $template, LibraryEntry $entry): string
    {
        $isAnime = $entry->title->media_type === MediaType::Anime;

        return strtr($template, [
            '{title}' => $entry->title->title,
            '{genre}' => $entry->title->genres->pluck('name')->first() ?? 'genre',
            '{medium}' => $isAnime ? 'show' : 'series',
            '{unit}' => $isAnime ? 'episode' : 'chapter',
            '{craft}' => $isAnime ? 'animation' : 'art',
            '{re}' => $isAnime ? 'rewatch' : 'reread',
            '{n}' => (string) max(1, $entry->episodes_watched ?: $entry->chapters_read),
        ]);
    }

    private function log(User $user, string $action, string $description, CarbonImmutable $at, ?object $subject = null): void
    {
        $this->activity[] = [
            'user_id' => $user->id,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'description' => $description,
            'meta' => null,
            'created_at' => $at,
        ];
    }

    /**
     * @template T
     *
     * @param  array<int, T>  $items
     * @return T
     */
    private function pick(array $items): mixed
    {
        return $items[mt_rand(0, count($items) - 1)];
    }

    private function random(): float
    {
        return mt_rand() / mt_getrandmax();
    }

    private function chance(float $probability): bool
    {
        return $this->random() < $probability;
    }

    /** Standard normal sample (Box-Muller), so ratings cluster around each member's usual score. */
    private function gaussian(): float
    {
        return sqrt(-2 * log(max($this->random(), 1e-9))) * cos(2 * M_PI * $this->random());
    }

    private function between(CarbonImmutable $from, CarbonImmutable $to): CarbonImmutable
    {
        return $to->lessThanOrEqualTo($from) ? $from : $from->addSeconds(mt_rand(0, $from->diffInSeconds($to)));
    }

    private function min(CarbonImmutable $a, CarbonImmutable $b): CarbonImmutable
    {
        return $a->lessThan($b) ? $a : $b;
    }
}
