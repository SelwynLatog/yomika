<?php

namespace App\Http\Controllers;

use App\Enums\JournalKind;
use App\Enums\MediaType;
use App\Enums\PublicationStatus;
use App\Models\Collection;
use App\Models\Creator;
use App\Models\Genre;
use App\Models\JournalEntry;
use App\Models\LibraryEntry;
use App\Models\PhysicalVolume;
use App\Models\Setting;
use App\Models\Title;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function suggest(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q', ''));
        if (mb_strlen($q) < 1) {
            return response()->json(['results' => []]);
        }

        $titles = Title::query()
            ->withCount('libraryEntries')
            ->where(function ($query) use ($q) {
                $query->where('title', 'like', "%{$q}%")
                    ->orWhere('alternative_title', 'like', "%{$q}%")
                    ->orWhereHas('creators', fn ($cq) => $cq->where('name', 'like', "%{$q}%"));
            })
            ->orderByRaw('CASE WHEN title LIKE ? THEN 0 ELSE 1 END', ["{$q}%"])
            ->orderByDesc('library_entries_count')
            ->orderBy('title')
            ->limit(8)
            ->get();

        $results = $titles->map(function (Title $t) {
            $metaParts = array_filter([
                $t->format ?? $t->media_type->label(),
                $t->release_year ? (string) $t->release_year : null,
                $t->episodes_total ? "{$t->episodes_total} eps" : ($t->chapters_total ? "{$t->chapters_total} ch" : null),
            ]);

            return [
                'id' => $t->id,
                'title' => $t->title,
                'alternative_title' => $t->alternative_title,
                'media_type' => $t->media_type->label(),
                'format' => $t->format ?? $t->media_type->label(),
                'release_year' => $t->release_year,
                'meta' => implode(' · ', $metaParts),
                'cover_url' => $t->cover_url,
                'url' => route('catalog.show', $t->slug),
            ];
        })->values()->all();

        return response()->json(['results' => $results]);
    }

    public function index(Request $request): View
    {
        $perPage = max(12, min(60, (int) Setting::getValue('items_per_page', '24')));

        $query = Title::query()
            ->withCount('libraryEntries')
            ->withAvg('libraryEntries', 'rating');

        if ($search = trim((string) $request->input('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('alternative_title', 'like', "%{$search}%")
                    ->orWhereHas('creators', fn ($cq) => $cq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($mediaType = $request->input('media_type')) {
            if (in_array($mediaType, MediaType::values(), true)) {
                $query->where('media_type', $mediaType);
            }
        }

        if ($genreSlug = $request->input('genre')) {
            $query->whereHas('genres', fn ($gq) => $gq->where('slug', $genreSlug));
        }

        if ($year = $request->input('year')) {
            $query->where('release_year', (int) $year);
        }

        if ($format = $request->input('format')) {
            $query->where('format', $format);
        }

        if ($status = $request->input('publication_status')) {
            if (in_array($status, PublicationStatus::values(), true)) {
                $query->where('publication_status', $status);
            }
        }

        $sort = $request->input('sort', 'popular');
        match ($sort) {
            'latest' => $query->orderByDesc('id'),
            'rating' => $query->orderByDesc('library_entries_avg_rating')->orderBy('title'),
            'title_asc' => $query->orderBy('title'),
            'year_desc' => $query->orderByDesc('release_year')->orderBy('title'),
            default => $query->orderByDesc('library_entries_count')->orderBy('title'),
        };

        $titles = $query->paginate($perPage)->withQueryString();

        $filterMeta = Cache::remember('catalog_filter_meta_v1', 300, function () {
            return [
                'genres' => Genre::query()->orderBy('name')->get(['id', 'name', 'slug']),
                'years' => Title::query()->whereNotNull('release_year')->distinct()->orderByDesc('release_year')->pluck('release_year'),
                'formats' => Title::query()->whereNotNull('format')->distinct()->orderBy('format')->pluck('format'),
            ];
        });

        $genres = $filterMeta['genres'];
        $years = $filterMeta['years'];
        $formats = $filterMeta['formats'];

        $userLibraryMap = Auth::check()
            ? LibraryEntry::query()->forUser(Auth::user())->whereIn('title_id', $titles->pluck('id'))->get()->keyBy('title_id')
            : collect();

        return view('catalog.index', compact(
            'titles',
            'genres',
            'years',
            'formats',
            'sort',
            'userLibraryMap'
        ));
    }

    public function show(Title $title): View
    {
        $title->load([
            'genres',
            'creators',
            'relationsFrom.relatedTitle',
            'relationsTo.title',
        ])->loadCount('libraryEntries')->loadAvg('libraryEntries', 'rating');

        $relatedTitles = $title->allRelatedTitles();

        $publicReviews = JournalEntry::query()
            ->where('title_id', $title->id)
            ->publicReviews()
            ->with('user')
            ->latest('entry_date')
            ->paginate(10, ['*'], 'reviews_page');

        $user = Auth::user();
        $userEntry = null;
        $userJournals = collect();
        $userCollections = collect();
        $titleCollectionIds = [];
        $userPhysicalVolumes = collect();

        if ($user) {
            $userEntry = LibraryEntry::query()
                ->forUser($user)
                ->where('title_id', $title->id)
                ->with(['tags', 'progressLogs'])
                ->first();

            $userJournals = JournalEntry::query()
                ->forUser($user)
                ->where('title_id', $title->id)
                ->latest('entry_date')
                ->get();

            $userCollections = Collection::query()
                ->forUser($user)
                ->withCount('titles')
                ->orderBy('name')
                ->get();

            $titleCollectionIds = $title->collections()
                ->where('collections.user_id', $user->id)
                ->pluck('collections.id')
                ->all();

            $userPhysicalVolumes = PhysicalVolume::query()
                ->forUser($user)
                ->where('title_id', $title->id)
                ->orderBy('volume_number')
                ->get();
        }

        $journalKinds = JournalKind::cases();

        return view('catalog.show', compact(
            'title',
            'relatedTitles',
            'publicReviews',
            'userEntry',
            'userJournals',
            'userCollections',
            'titleCollectionIds',
            'userPhysicalVolumes',
            'journalKinds'
        ));
    }

    public function genre(Genre $genre, Request $request): View
    {
        $perPage = max(12, min(60, (int) Setting::getValue('items_per_page', '24')));

        $titles = $genre->titles()
            ->withCount('libraryEntries')
            ->withAvg('libraryEntries', 'rating')
            ->orderByDesc('library_entries_count')
            ->orderBy('title')
            ->paginate($perPage)
            ->withQueryString();

        $userLibraryMap = Auth::check()
            ? LibraryEntry::query()->forUser(Auth::user())->whereIn('title_id', $titles->pluck('id'))->get()->keyBy('title_id')
            : collect();

        return view('catalog.genre', compact('genre', 'titles', 'userLibraryMap'));
    }

    public function creator(Creator $creator, Request $request): View
    {
        $perPage = max(12, min(60, (int) Setting::getValue('items_per_page', '24')));

        $titles = $creator->titles()
            ->withCount('libraryEntries')
            ->withAvg('libraryEntries', 'rating')
            ->orderByDesc('release_year')
            ->orderBy('title')
            ->paginate($perPage)
            ->withQueryString();

        $userLibraryMap = Auth::check()
            ? LibraryEntry::query()->forUser(Auth::user())->whereIn('title_id', $titles->pluck('id'))->get()->keyBy('title_id')
            : collect();

        return view('catalog.creator', compact('creator', 'titles', 'userLibraryMap'));
    }
}
