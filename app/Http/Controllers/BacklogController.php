<?php

namespace App\Http\Controllers;

use App\Enums\LibraryStatus;
use App\Enums\PriorityLevel;
use App\Models\Genre;
use App\Models\LibraryEntry;
use App\Models\Tag;
use App\Services\ProgressService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BacklogController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $tab = $request->input('tab', LibraryStatus::PlanToWatch->value);
        if (! in_array($tab, [LibraryStatus::PlanToWatch->value, LibraryStatus::PlanToRead->value], true)) {
            $tab = LibraryStatus::PlanToWatch->value;
        }

        $watchCount = LibraryEntry::query()->forUser($user)->status(LibraryStatus::PlanToWatch)->count();
        $readCount = LibraryEntry::query()->forUser($user)->status(LibraryStatus::PlanToRead)->count();

        $query = $this->filteredBacklogQuery($request, $tab);

        $entries = $query
            ->with(['title.genres', 'tags'])
            ->orderByRaw("CASE priority WHEN 'high' THEN 1 WHEN 'medium' THEN 2 WHEN 'low' THEN 3 ELSE 4 END")
            ->orderByDesc('created_at')
            ->paginate(24)
            ->withQueryString();

        $recentlyAdded = LibraryEntry::query()
            ->forUser($user)
            ->whereIn('status', [LibraryStatus::PlanToWatch->value, LibraryStatus::PlanToRead->value])
            ->with('title')
            ->latest('created_at')
            ->limit(6)
            ->get();

        $genres = Genre::query()->orderBy('name')->get();
        $tags = Tag::query()->forUser($user)->orderBy('name')->get();

        return view('backlog.index', compact(
            'tab',
            'watchCount',
            'readCount',
            'entries',
            'recentlyAdded',
            'genres',
            'tags'
        ));
    }

    public function start(Request $request, LibraryEntry $libraryEntry, ProgressService $progressService): RedirectResponse
    {
        $this->authorize('update', $libraryEntry);
        $entry = $progressService->startFromBacklog($libraryEntry, $request->user());

        return back()->with('toast', [
            'type' => 'success',
            'message' => "Started {$entry->title?->title}! Moved to {$entry->status->label()}.",
        ]);
    }

    public function surprise(Request $request): JsonResponse
    {
        $tab = $request->input('tab', LibraryStatus::PlanToWatch->value);
        if (! in_array($tab, [LibraryStatus::PlanToWatch->value, LibraryStatus::PlanToRead->value], true)) {
            $tab = LibraryStatus::PlanToWatch->value;
        }

        $entries = $this->filteredBacklogQuery($request, $tab)
            ->with(['title.genres'])
            ->get();

        if ($entries->isEmpty()) {
            return response()->json([
                'ok' => false,
                'message' => 'No backlog items match your current filters.',
            ], 404);
        }

        /** @var LibraryEntry $pick */
        $pick = $entries->random();
        $title = $pick->title;

        return response()->json([
            'ok' => true,
            'entry_id' => $pick->id,
            'title' => $title?->title,
            'format' => $title?->format ?? $title?->media_type?->label(),
            'release_year' => $title?->release_year,
            'episodes_total' => $title?->episodes_total,
            'chapters_total' => $title?->chapters_total,
            'priority' => $pick->priority?->label() ?? 'Normal',
            'cover_url' => $title?->cover_url,
            'genres' => $title?->genres->pluck('name')->take(4)->values()->all() ?? [],
            'catalog_url' => $title ? route('catalog.show', $title->slug) : '#',
            'start_url' => route('backlog.start', $pick),
        ]);
    }

    protected function filteredBacklogQuery(Request $request, string $tab): Builder
    {
        $query = LibraryEntry::query()
            ->forUser($request->user())
            ->status($tab);

        if ($priority = $request->input('priority')) {
            if (in_array($priority, PriorityLevel::values(), true)) {
                $query->where('priority', $priority);
            }
        }

        if ($genreSlug = $request->input('genre')) {
            $query->whereHas('title.genres', fn ($gq) => $gq->where('slug', $genreSlug));
        }

        if ($tagId = $request->input('tag')) {
            $query->whereHas('tags', fn ($tq) => $tq->where('tags.id', (int) $tagId));
        }

        if ($length = $request->input('length')) {
            $isWatch = $tab === LibraryStatus::PlanToWatch->value;
            $column = $isWatch ? 'episodes_total' : 'chapters_total';

            $query->whereHas('title', function ($tq) use ($length, $column, $isWatch) {
                if ($isWatch) {
                    match ($length) {
                        'short' => $tq->where($column, '<=', 13),
                        'medium' => $tq->whereBetween($column, [14, 26]),
                        'long' => $tq->where($column, '>=', 27),
                        default => null,
                    };
                } else {
                    match ($length) {
                        'short' => $tq->where($column, '<=', 50),
                        'medium' => $tq->whereBetween($column, [51, 150]),
                        'long' => $tq->where($column, '>=', 151),
                        default => null,
                    };
                }
            });
        }

        return $query;
    }
}
