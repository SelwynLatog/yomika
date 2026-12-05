<?php

namespace App\Services;

use App\Enums\JournalKind;
use App\Enums\LibraryStatus;
use App\Enums\MediaType;
use App\Enums\ReportStatus;
use App\Models\ActivityLog;
use App\Models\Collection;
use App\Models\JournalEntry;
use App\Models\LibraryEntry;
use App\Models\PhysicalVolume;
use App\Models\ProgressLog;
use App\Models\Report;
use App\Models\Title;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection as SupportCollection;

class StatsService
{
    /**
     * Gather comprehensive personal dashboard statistics for a user.
     *
     * @return array<string, mixed>
     */
    public function dashboardStats(User $user): array
    {
        $entries = LibraryEntry::query()
            ->forUser($user)
            ->with(['title.genres'])
            ->get();

        $animeCompleted = $entries->filter(function (LibraryEntry $e) {
            return $e->status === LibraryStatus::Completed
                && $e->title
                && $e->title->media_type !== MediaType::Manga;
        })->count();

        $mangaCompleted = $entries->filter(function (LibraryEntry $e) {
            return $e->status === LibraryStatus::Completed
                && $e->title
                && $e->title->media_type === MediaType::Manga;
        })->count();

        $episodesWatched = (int) $entries->sum('episodes_watched');
        $chaptersRead = (int) $entries->sum('chapters_read');

        $volumesQuery = PhysicalVolume::query()->forUser($user);
        $physicalVolumesOwned = (int) (clone $volumesQuery)->count();
        $physicalSpend = (float) (clone $volumesQuery)->sum('price');

        $statusBreakdown = [];
        foreach (LibraryStatus::cases() as $status) {
            $statusBreakdown[$status->value] = [
                'label' => $status->label(),
                'count' => $entries->where('status', $status)->count(),
            ];
        }

        $genreCounts = [];
        foreach ($entries as $entry) {
            if (! $entry->title) {
                continue;
            }
            foreach ($entry->title->genres as $genre) {
                if (! isset($genreCounts[$genre->id])) {
                    $genreCounts[$genre->id] = [
                        'name' => $genre->name,
                        'slug' => $genre->slug,
                        'count' => 0,
                        'rated_sum' => 0,
                        'rated_count' => 0,
                    ];
                }
                $genreCounts[$genre->id]['count']++;
                if ($entry->rating !== null) {
                    $genreCounts[$genre->id]['rated_sum'] += $entry->rating;
                    $genreCounts[$genre->id]['rated_count']++;
                }
            }
        }

        $favoriteGenres = collect($genreCounts)
            ->sortByDesc('count')
            ->take(8)
            ->map(function (array $g) {
                $g['avg_rating'] = $g['rated_count'] > 0
                    ? round($g['rated_sum'] / $g['rated_count'], 2)
                    : null;

                return $g;
            })
            ->values()
            ->all();

        $highestRated = $entries
            ->filter(fn (LibraryEntry $e) => $e->rating !== null && $e->title !== null)
            ->sortByDesc(fn (LibraryEntry $e) => ($e->rating * 100) + ($e->is_favorite ? 10 : 0))
            ->take(8)
            ->values();

        $recentCompletions = $entries
            ->filter(fn (LibraryEntry $e) => $e->status === LibraryStatus::Completed && $e->completed_on !== null && $e->title !== null)
            ->sortByDesc(fn (LibraryEntry $e) => $e->completed_on->timestamp)
            ->take(12)
            ->values();

        $monthlyActivity = $this->buildMonthlyActivity($user, $entries);

        $ratedEntries = $entries->filter(fn (LibraryEntry $e) => $e->rating !== null);
        $averageRating = $ratedEntries->isNotEmpty()
            ? round((float) $ratedEntries->avg('rating'), 2)
            : null;

        return [
            'total_entries' => $entries->count(),
            'anime_completed' => $animeCompleted,
            'manga_completed' => $mangaCompleted,
            'episodes_watched' => $episodesWatched,
            'chapters_read' => $chaptersRead,
            'physical_volumes_owned' => $physicalVolumesOwned,
            'physical_spend' => $physicalSpend,
            'average_rating' => $averageRating,
            'favorites_count' => $entries->where('is_favorite', true)->count(),
            'status_breakdown' => $statusBreakdown,
            'favorite_genres' => $favoriteGenres,
            'highest_rated' => $highestRated,
            'recent_completions' => $recentCompletions,
            'monthly_activity' => $monthlyActivity,
        ];
    }

    /**
     * Build annual story-style yearbook recap for a given year.
     *
     * @return array<string, mixed>
     */
    public function yearbook(User $user, int $year): array
    {
        $yearRange = [Carbon::create($year)->startOfYear(), Carbon::create($year)->endOfYear()];

        $completedInYear = LibraryEntry::query()
            ->forUser($user)
            ->status(LibraryStatus::Completed)
            ->whereBetween('completed_on', $yearRange)
            ->has('title')
            ->with(['title.genres'])
            ->get();

        $logsInYear = ProgressLog::query()->forUser($user)->whereBetween('logged_at', $yearRange)->get();
        $journalsInYear = JournalEntry::query()->forUser($user)->whereBetween('entry_date', $yearRange)->get();

        $firstActivity = collect([
            LibraryEntry::query()->forUser($user)->min('started_on'),
            LibraryEntry::query()->forUser($user)->min('completed_on'),
            ProgressLog::query()->forUser($user)->min('logged_at'),
            JournalEntry::query()->forUser($user)->min('entry_date'),
        ])->filter()->map(fn ($date) => Carbon::parse($date)->year)->min() ?? (int) now()->year;

        $availableYears = range((int) now()->year, min($firstActivity, (int) now()->year));

        $hasData = $completedInYear->isNotEmpty() || $logsInYear->isNotEmpty() || $journalsInYear->isNotEmpty();

        $animeCompleted = $completedInYear->filter(fn (LibraryEntry $e) => $e->title->media_type !== MediaType::Manga)->count();
        $mangaCompleted = $completedInYear->filter(fn (LibraryEntry $e) => $e->title->media_type === MediaType::Manga)->count();

        $episodesInYear = (int) $logsInYear
            ->where('metric.value', 'episodes')
            ->sum(fn (ProgressLog $l) => max(0, $l->to_value - $l->from_value));

        if ($episodesInYear === 0 && $completedInYear->isNotEmpty()) {
            $episodesInYear = (int) $completedInYear->sum('episodes_watched');
        }

        $chaptersInYear = (int) $logsInYear
            ->where('metric.value', 'chapters')
            ->sum(fn (ProgressLog $l) => max(0, $l->to_value - $l->from_value));

        if ($chaptersInYear === 0 && $completedInYear->isNotEmpty()) {
            $chaptersInYear = (int) $completedInYear->sum('chapters_read');
        }

        $topPosters = $completedInYear
            ->sortByDesc(fn (LibraryEntry $e) => (($e->rating ?? 0) * 1000) + ($e->is_favorite ? 500 : 0) + ($e->completed_on?->dayOfYear ?? 0))
            ->take(5)
            ->values();

        $lowestRated = $completedInYear
            ->filter(fn (LibraryEntry $e) => $e->rating !== null)
            ->sortBy(fn (LibraryEntry $e) => ($e->rating * 1000) + ($e->completed_on?->dayOfYear ?? 0))
            ->first();

        $genreTallies = [];
        foreach ($completedInYear as $entry) {
            foreach ($entry->title->genres as $genre) {
                $genreTallies[$genre->name] = ($genreTallies[$genre->name] ?? 0) + 1;
            }
        }
        arsort($genreTallies);
        $topGenres = collect($genreTallies)->take(5)->map(fn ($count, $name) => [
            'name' => $name,
            'count' => $count,
        ])->values()->all();

        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthCompletions = $completedInYear->filter(fn (LibraryEntry $e) => (int) $e->completed_on->month === $m)->count();
            $monthLogs = $logsInYear->filter(fn (ProgressLog $l) => (int) $l->logged_at->month === $m)->count();
            $months[$m] = [
                'month' => Carbon::create()->month($m)->format('M'),
                'full_month' => Carbon::create()->month($m)->format('F'),
                'completions' => $monthCompletions,
                'logs' => $monthLogs,
                'score' => ($monthCompletions * 3) + $monthLogs,
            ];
        }

        $busiestMonth = collect($months)->sortByDesc('score')->first();
        if (($busiestMonth['score'] ?? 0) === 0) {
            $busiestMonth = null;
        }

        $ratingDistribution = [];
        for ($r = 1; $r <= 10; $r++) {
            $ratingDistribution[$r] = $completedInYear->where('rating', $r)->count();
        }

        $reviewsCount = $journalsInYear->where('kind', JournalKind::Review)->count();
        $averageScore = $completedInYear->whereNotNull('rating')->isNotEmpty()
            ? round((float) $completedInYear->whereNotNull('rating')->avg('rating'), 2)
            : null;

        return [
            'year' => $year,
            'available_years' => $availableYears,
            'has_data' => $hasData,
            'total_completed' => $completedInYear->count(),
            'anime_completed' => $animeCompleted,
            'manga_completed' => $mangaCompleted,
            'episodes_logged' => $episodesInYear,
            'chapters_logged' => $chaptersInYear,
            'reviews_count' => $reviewsCount,
            'journal_count' => $journalsInYear->count(),
            'average_score' => $averageScore,
            'top_posters' => $topPosters,
            'lowest_rated' => $lowestRated,
            'top_genres' => $topGenres,
            'busiest_month' => $busiestMonth,
            'monthly_series' => array_values($months),
            'rating_distribution' => $ratingDistribution,
        ];
    }

    /**
     * Platform-wide metrics for the admin dashboard.
     *
     * @return array<string, mixed>
     */
    public function adminStats(): array
    {
        return [
            'users_total' => User::query()->count(),
            'users_suspended' => User::query()->where('is_suspended', true)->count(),
            'titles_total' => Title::query()->count(),
            'anime_total' => Title::query()->where('media_type', MediaType::Anime->value)->count(),
            'manga_total' => Title::query()->where('media_type', MediaType::Manga->value)->count(),
            'library_entries_total' => LibraryEntry::query()->count(),
            'collections_total' => Collection::query()->count(),
            'journal_entries_total' => JournalEntry::query()->count(),
            'open_reports_count' => Report::query()->where('status', ReportStatus::Open->value)->count(),
            'recent_activity' => ActivityLog::query()->with('user')->latest('created_at')->limit(10)->get(),
            'community_trend' => $this->communityTrend(),
            'most_tracked' => Title::query()
                ->withCount('libraryEntries')
                ->withAvg('libraryEntries', 'rating')
                ->orderByDesc('library_entries_count')
                ->limit(5)
                ->get(),
        ];
    }

    /**
     * New members, progress updates and public reviews per month over the past year. Dates are
     * bucketed in PHP so the queries stay portable across MySQL and SQLite.
     *
     * @return array<int, array{label: string, new_members: int, progress_updates: int, reviews: int}>
     */
    protected function communityTrend(): array
    {
        $start = now()->startOfMonth()->subMonths(11);
        $months = [];
        for ($i = 0; $i < 12; $i++) {
            $month = $start->copy()->addMonths($i);
            $months[$month->format('Y-m')] = ['label' => $month->format('M'), 'new_members' => 0, 'progress_updates' => 0, 'reviews' => 0];
        }

        $sources = [
            'new_members' => User::query()->where('created_at', '>=', $start)->pluck('created_at'),
            'progress_updates' => ProgressLog::query()->where('logged_at', '>=', $start)->pluck('logged_at'),
            'reviews' => JournalEntry::query()->publicReviews()->where('created_at', '>=', $start)->pluck('created_at'),
        ];

        foreach ($sources as $series => $dates) {
            foreach ($dates as $date) {
                $months[Carbon::parse($date)->format('Y-m')][$series]++;
            }
        }

        return array_values($months);
    }

    /**
     * Build a rolling 12-month activity breakdown portable across MySQL and SQLite.
     *
     * @param  SupportCollection<int, LibraryEntry>  $entries
     * @return array<int, array{label: string, completions: int, logs: int}>
     */
    protected function buildMonthlyActivity(User $user, SupportCollection $entries): array
    {
        $start = now()->startOfMonth()->subMonths(11);

        $logs = ProgressLog::query()
            ->forUser($user)
            ->where('logged_at', '>=', $start)
            ->get();

        $series = [];
        for ($i = 0; $i < 12; $i++) {
            $cursor = $start->copy()->addMonths($i);
            $key = $cursor->format('Y-m');
            $series[$key] = [
                'label' => $cursor->format('M Y'),
                'completions' => 0,
                'logs' => 0,
            ];
        }

        foreach ($entries as $entry) {
            if ($entry->status === LibraryStatus::Completed && $entry->completed_on) {
                $key = $entry->completed_on->format('Y-m');
                if (isset($series[$key])) {
                    $series[$key]['completions']++;
                }
            }
        }

        foreach ($logs as $log) {
            if ($log->logged_at) {
                $key = $log->logged_at->format('Y-m');
                if (isset($series[$key])) {
                    $series[$key]['logs']++;
                }
            }
        }

        return array_values($series);
    }
}
