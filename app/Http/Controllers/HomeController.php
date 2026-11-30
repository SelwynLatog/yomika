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
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();

        $publicData = Cache::remember('home_discover_v1', 60, function () {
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

            return compact(
                'recentlyAdded',
                'popularTitles',
                'topRatedTitles',
                'genres',
                'publicCollections',
                'publicReviews'
            );
        });

        $recentlyAdded = $publicData['recentlyAdded'];
        $popularTitles = $publicData['popularTitles'];
        $topRatedTitles = $publicData['topRatedTitles'];
        $genres = $publicData['genres'];
        $publicCollections = $publicData['publicCollections'];
        $publicReviews = $publicData['publicReviews'];

        $userLibraryMap = collect();
        $inProgressEntries = collect();
        $heroEntry = null;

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
        }

        $heroTitle = $heroEntry?->title
            ?? $topRatedTitles->first()
            ?? $popularTitles->first()
            ?? $recentlyAdded->first();

        return view('home', compact(
            'heroTitle',
            'heroEntry',
            'inProgressEntries',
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
