<?php

namespace App\Http\Controllers;

use App\Enums\LibraryStatus;
use App\Models\Collection;
use App\Models\Genre;
use App\Models\JournalEntry;
use App\Models\LibraryEntry;
use App\Models\Title;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();

        $recentlyAdded = Title::query()
            ->latest('id')
            ->limit(12)
            ->get();

        $popularTitles = Title::query()
            ->withCount('libraryEntries')
            ->withAvg('libraryEntries', 'rating')
            ->orderByDesc('library_entries_count')
            ->orderBy('title')
            ->limit(12)
            ->get();

        $topRatedTitles = Title::query()
            ->whereHas('libraryEntries', fn ($q) => $q->whereNotNull('rating'), '>=', 2)
            ->withCount(['libraryEntries as raters_count' => fn ($q) => $q->whereNotNull('rating')])
            ->withAvg('libraryEntries', 'rating')
            ->orderByDesc('library_entries_avg_rating')
            ->limit(12)
            ->get();

        if ($topRatedTitles->isEmpty()) {
            $topRatedTitles = Title::query()
                ->withCount('libraryEntries')
                ->withAvg('libraryEntries', 'rating')
                ->orderByDesc('library_entries_avg_rating')
                ->limit(12)
                ->get();
        }

        $genres = Genre::query()
            ->withCount('titles')
            ->orderByDesc('titles_count')
            ->limit(16)
            ->get();

        $publicCollections = Collection::query()
            ->public()
            ->with(['user', 'titles' => fn ($q) => $q->limit(4)])
            ->withCount('titles')
            ->latest('updated_at')
            ->limit(6)
            ->get();

        $publicReviews = JournalEntry::query()
            ->publicReviews()
            ->with(['user', 'title'])
            ->latest('entry_date')
            ->limit(4)
            ->get();

        $userLibraryMap = collect();
        $inProgressEntries = collect();
        $heroEntry = null;
        $upNext = collect();
        $summary = null;

        if ($user) {
            $shownTitleIds = $recentlyAdded->pluck('id')
                ->merge($popularTitles->pluck('id'))
                ->merge($topRatedTitles->pluck('id'))
                ->unique()
                ->values()
                ->all();

            $userLibraryMap = LibraryEntry::query()
                ->forUser($user)
                ->whereIn('title_id', $shownTitleIds)
                ->get()
                ->keyBy('title_id');

            $inProgressEntries = LibraryEntry::query()
                ->forUser($user)
                ->whereIn('status', [LibraryStatus::Watching->value, LibraryStatus::Reading->value])
                ->with('title')
                ->orderByDesc('last_progress_at')
                ->limit(6)
                ->get();

            $heroEntry = $inProgressEntries->first();

            $backlogStatuses = [LibraryStatus::PlanToWatch->value, LibraryStatus::PlanToRead->value];

            $upNext = LibraryEntry::query()
                ->forUser($user)
                ->whereIn('status', $backlogStatuses)
                ->with('title')
                ->orderByPriority()
                ->latest('id')
                ->limit(4)
                ->get();

            $statusCounts = LibraryEntry::query()->forUser($user)->has('title')
                ->selectRaw('status, COUNT(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status');

            $summary = [
                'library' => $statusCounts->sum(),
                'in_progress' => $statusCounts->only([LibraryStatus::Watching->value, LibraryStatus::Reading->value])->sum(),
                'backlog' => $statusCounts->only($backlogStatuses)->sum(),
                'completed_this_year' => LibraryEntry::query()->forUser($user)->status(LibraryStatus::Completed)
                    ->whereBetween('completed_on', [now()->startOfYear(), now()->endOfYear()])->count(),
            ];
        }

        $heroTitle = $heroEntry?->title
            ?? $topRatedTitles->first()
            ?? $popularTitles->first()
            ?? $recentlyAdded->first();

        return view('home', compact(
            'heroTitle',
            'heroEntry',
            'inProgressEntries',
            'upNext',
            'summary',
            'recentlyAdded',
            'popularTitles',
            'topRatedTitles',
            'genres',
            'publicCollections',
            'publicReviews',
            'userLibraryMap'
        ));
    }
}
