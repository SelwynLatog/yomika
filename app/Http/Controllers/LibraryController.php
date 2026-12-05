<?php

namespace App\Http\Controllers;

use App\Enums\LibraryStatus;
use App\Enums\MediaType;
use App\Enums\ProgressMetric;
use App\Http\Requests\LibraryEntryStoreRequest;
use App\Http\Requests\LibraryEntryUpdateRequest;
use App\Http\Requests\ProgressUpdateRequest;
use App\Models\LibraryEntry;
use App\Models\ProgressLog;
use App\Models\Setting;
use App\Models\Tag;
use App\Models\Title;
use App\Services\ActivityLogger;
use App\Services\ProgressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LibraryController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $perPage = max(12, min(60, (int) Setting::getValue('items_per_page', '24')));

        $view = in_array($request->input('view'), ['grid', 'list'], true)
            ? $request->input('view')
            : $request->session()->get('library_view', 'grid');
        $request->session()->put('library_view', $view);

        // Entries on archived (soft-deleted) titles are left out of both the counts and the list.
        $statusCounts = LibraryEntry::query()
            ->forUser($user)
            ->has('title')
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();

        $totalCount = array_sum($statusCounts);

        $query = LibraryEntry::query()
            ->forUser($user)
            ->has('title')
            ->with(['title.genres', 'tags']);

        $activeStatus = $request->input('status', 'all');
        if ($activeStatus !== 'all' && in_array($activeStatus, LibraryStatus::values(), true)) {
            $query->status($activeStatus);
        }

        if ($search = trim((string) $request->input('q', ''))) {
            $query->whereHas('title', function ($tq) use ($search) {
                $tq->where('title', 'like', "%{$search}%")
                    ->orWhere('alternative_title', 'like', "%{$search}%");
            });
        }

        if ($mediaType = $request->input('media_type')) {
            if (in_array($mediaType, MediaType::values(), true)) {
                $query->whereHas('title', fn ($tq) => $tq->where('media_type', $mediaType));
            }
        }

        if ($rating = $request->input('rating')) {
            $query->where('rating', (int) $rating);
        }

        if ($tagId = $request->input('tag')) {
            $query->whereHas('tags', fn ($tq) => $tq->where('tags.id', (int) $tagId));
        }

        if ($request->boolean('favorite')) {
            $query->where('is_favorite', true);
        }

        $sort = $request->input('sort', 'updated');
        match ($sort) {
            'completed_desc' => $query->orderByDesc('completed_on')->orderByDesc('updated_at'),
            'rating_desc' => $query->orderByDesc('rating')->orderByDesc('updated_at'),
            'title_asc' => $query->join('titles', 'titles.id', '=', 'library_entries.title_id')
                ->orderBy('titles.title')
                ->select('library_entries.*'),
            default => $query->orderByDesc('last_progress_at')->orderByDesc('updated_at'),
        };

        $entries = $query->paginate($perPage)->withQueryString();
        $tags = Tag::query()->forUser($user)->orderBy('name')->get();

        return view('library.index', compact(
            'entries',
            'statusCounts',
            'totalCount',
            'activeStatus',
            'view',
            'sort',
            'tags'
        ));
    }

    public function store(LibraryEntryStoreRequest $request, ActivityLogger $activityLogger): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $title = Title::query()->findOrFail($request->integer('title_id'));
        $status = LibraryStatus::from($request->string('status')->value());

        $existing = LibraryEntry::query()->forUser($user)->where('title_id', $title->id)->first();
        if ($existing) {
            $message = "{$title->title} is already in your library ({$existing->status->label()}).";

            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $message], 409)
                : back()->with('toast', ['type' => 'info', 'message' => $message]);
        }

        $entry = DB::transaction(function () use ($user, $title, $status, $request, $activityLogger) {
            $entry = LibraryEntry::query()->create([
                'user_id' => $user->id,
                'title_id' => $title->id,
                'status' => $status,
                'priority' => $request->input('priority'),
                'started_on' => $status->isInProgress() ? today() : null,
                'completed_on' => $status === LibraryStatus::Completed ? today() : null,
                'last_progress_at' => now(),
            ]);

            $activityLogger->log(
                $user,
                'library_added',
                "Added {$title->title} to library as {$status->label()}.",
                $title,
                ['status' => $status->value]
            );

            return $entry->load('title');
        });

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => "{$title->title} saved as {$status->label()}.",
                'entry' => $entry,
            ]);
        }

        return back()->with('toast', ['type' => 'success', 'message' => "{$title->title} added to your library ({$status->label()})."]);
    }

    public function update(
        LibraryEntryUpdateRequest $request,
        LibraryEntry $libraryEntry,
        ProgressService $progressService,
        ActivityLogger $activityLogger
    ): RedirectResponse {
        $this->authorize('update', $libraryEntry);
        $libraryEntry->loadMissing('title');

        $newStatus = LibraryStatus::from($request->string('status')->value());

        DB::transaction(function () use ($request, $libraryEntry, $newStatus, $progressService, $activityLogger) {
            $libraryEntry->status = $newStatus;
            $libraryEntry->rating = $request->filled('rating') ? $request->integer('rating') : null;
            $libraryEntry->is_favorite = $request->boolean('is_favorite');
            $libraryEntry->priority = $request->filled('priority') ? $request->input('priority') : null;
            $libraryEntry->started_on = $request->filled('started_on') ? $request->input('started_on') : $libraryEntry->started_on;
            $libraryEntry->completed_on = $request->filled('completed_on')
                ? $request->input('completed_on')
                : ($newStatus === LibraryStatus::Completed && $libraryEntry->completed_on === null ? today() : $libraryEntry->completed_on);
            $libraryEntry->save();

            if ($request->filled('episodes_watched')) {
                $val = $request->integer('episodes_watched');
                if ($val !== (int) $libraryEntry->episodes_watched) {
                    $progressService->updateProgress($libraryEntry, ProgressMetric::Episodes, $val, $request->user());
                }
            }

            if ($request->filled('chapters_read')) {
                $val = $request->integer('chapters_read');
                if ($val !== (int) $libraryEntry->chapters_read) {
                    $progressService->updateProgress($libraryEntry, ProgressMetric::Chapters, $val, $request->user());
                }
            }

            if ($request->filled('volumes_read')) {
                $val = $request->integer('volumes_read');
                if ($val !== (int) $libraryEntry->volumes_read) {
                    $progressService->updateProgress($libraryEntry, ProgressMetric::Volumes, $val, $request->user());
                }
            }

            if ($request->has('tags')) {
                $tagNames = collect(explode(',', (string) $request->input('tags', '')))
                    ->map(fn (string $t) => trim(mb_strtolower($t)))
                    ->filter()
                    ->unique()
                    ->take(15);

                $tagIds = $tagNames->map(function (string $name) use ($request) {
                    return Tag::query()->firstOrCreate([
                        'user_id' => $request->user()->id,
                        'name' => mb_substr($name, 0, 60),
                    ])->id;
                })->all();

                $libraryEntry->tags()->sync($tagIds);
            }

            $titleName = $libraryEntry->title?->title ?? 'Title';
            $activityLogger->log($request->user(), 'library_updated', "Updated library entry for {$titleName}.", $libraryEntry->title ?? $libraryEntry);
        });

        return back()->with('toast', ['type' => 'success', 'message' => 'Library entry updated.']);
    }

    public function destroy(Request $request, LibraryEntry $libraryEntry, ActivityLogger $activityLogger): RedirectResponse
    {
        $this->authorize('delete', $libraryEntry);
        $libraryEntry->loadMissing('title');
        $titleName = $libraryEntry->title?->title ?? 'Title';
        $title = $libraryEntry->title;

        DB::transaction(function () use ($libraryEntry, $request, $titleName, $title, $activityLogger) {
            $libraryEntry->tags()->detach();
            $libraryEntry->progressLogs()->delete();
            $libraryEntry->delete();

            $activityLogger->log(
                $request->user(),
                'library_removed',
                "Removed {$titleName} from personal library (kept journal entries and collections).",
                $title
            );
        });

        return redirect()->route('library.index')
            ->with('toast', ['type' => 'info', 'message' => "{$titleName} removed from your library. Journal entries and collections were preserved."]);
    }

    public function toggleFavorite(Request $request, LibraryEntry $libraryEntry, ActivityLogger $activityLogger): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $libraryEntry);
        $libraryEntry->loadMissing('title');

        $libraryEntry->is_favorite = ! $libraryEntry->is_favorite;
        $libraryEntry->save();

        $titleName = $libraryEntry->title?->title ?? 'Title';
        $activityLogger->log(
            $request->user(),
            $libraryEntry->is_favorite ? 'favorited' : 'unfavorited',
            ($libraryEntry->is_favorite ? 'Marked ' : 'Removed favorite on ').$titleName,
            $libraryEntry->title ?? $libraryEntry
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'is_favorite' => $libraryEntry->is_favorite,
            ]);
        }

        return back()->with('toast', ['type' => 'success', 'message' => $libraryEntry->is_favorite ? 'Marked as favorite.' : 'Removed from favorites.']);
    }

    public function updateProgress(
        ProgressUpdateRequest $request,
        LibraryEntry $libraryEntry,
        ProgressService $progressService
    ): JsonResponse|RedirectResponse {
        $this->authorize('update', $libraryEntry);
        $libraryEntry->loadMissing('title');

        $metric = ProgressMetric::from($request->string('metric')->value());
        $current = $libraryEntry->currentProgressValue($metric);

        $targetValue = $request->filled('value')
            ? $request->integer('value')
            : $current + $request->integer('delta', 0);

        $result = $progressService->updateProgress($libraryEntry, $metric, $targetValue, $request->user());

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'metric' => $result['metric'],
                'value' => $result['value'],
                'total' => $result['total'],
                'percent' => $result['percent'],
                'status' => $result['status'],
                'status_label' => $result['status_label'],
                'status_color_class' => $result['status_color_class'],
                'completed_now' => $result['completed_now'],
                'started_now' => $result['started_now'],
                'message' => $result['completed_now']
                    ? "Completed {$libraryEntry->title?->title}!"
                    : "Progress updated to {$result['value']}.",
            ]);
        }

        return back()->with('toast', [
            'type' => 'success',
            'message' => $result['completed_now']
                ? "Completed {$libraryEntry->title?->title}!"
                : 'Progress updated.',
        ]);
    }

    public function history(Request $request): View
    {
        $logs = ProgressLog::query()
            ->forUser($request->user())
            ->with(['libraryEntry.title'])
            ->latest('logged_at')
            ->paginate(30)
            ->withQueryString();

        return view('library.history', compact('logs'));
    }
}
