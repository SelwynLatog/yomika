<?php

namespace App\Http\Controllers;

use App\Http\Requests\CollectionRequest;
use App\Models\Collection;
use App\Models\LibraryEntry;
use App\Models\Title;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CollectionController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $myCollections = Collection::query()
            ->forUser($user)
            ->with(['titles' => fn ($q) => $q->limit(4)])
            ->withCount('titles')
            ->latest('updated_at')
            ->paginate(12, ['*'], 'mine_page')
            ->withQueryString();

        $communityCollections = Collection::query()
            ->public()
            ->where('user_id', '!=', $user->id)
            ->with(['user', 'titles' => fn ($q) => $q->limit(4)])
            ->withCount('titles')
            ->latest('updated_at')
            ->paginate(12, ['*'], 'community_page')
            ->withQueryString();

        return view('collections.index', compact('myCollections', 'communityCollections'));
    }

    public function create(): View
    {
        return view('collections.create');
    }

    public function store(CollectionRequest $request, ActivityLogger $activityLogger): RedirectResponse
    {
        $name = $request->string('name')->trim()->value();
        $slug = $this->uniqueSlug($name);

        $collection = Collection::query()->create([
            'user_id' => $request->user()->id,
            'name' => $name,
            'slug' => $slug,
            'description' => $request->input('description'),
            'is_public' => $request->boolean('is_public'),
        ]);

        $activityLogger->log($request->user(), 'collection_created', "Created collection \"{$collection->name}\".", $collection);

        return redirect()->route('collections.show', $collection)
            ->with('toast', ['type' => 'success', 'message' => 'Collection created.']);
    }

    public function show(Collection $collection): View
    {
        $this->authorize('view', $collection);
        $collection->load(['user', 'titles.genres']);

        return view('collections.show', compact('collection'));
    }

    public function publicShow(Request $request, Collection $collection): View
    {
        $this->authorize('view', $collection);
        $collection->load(['user', 'titles.genres']);

        $userLibraryMap = $request->user()
            ? LibraryEntry::query()->forUser($request->user())->whereIn('title_id', $collection->titles->pluck('id'))->get()->keyBy('title_id')
            : collect();

        return view('collections.public', compact('collection', 'userLibraryMap'));
    }

    public function edit(Collection $collection): View
    {
        $this->authorize('update', $collection);

        return view('collections.edit', compact('collection'));
    }

    public function update(CollectionRequest $request, Collection $collection, ActivityLogger $activityLogger): RedirectResponse
    {
        $this->authorize('update', $collection);

        $collection->update([
            'name' => $request->string('name')->trim()->value(),
            'description' => $request->input('description'),
            'is_public' => $request->boolean('is_public'),
        ]);

        $activityLogger->log($request->user(), 'collection_updated', "Updated collection \"{$collection->name}\".", $collection);

        return redirect()->route('collections.show', $collection)
            ->with('toast', ['type' => 'success', 'message' => 'Collection updated.']);
    }

    public function destroy(Request $request, Collection $collection, ActivityLogger $activityLogger): RedirectResponse
    {
        $this->authorize('delete', $collection);
        $name = $collection->name;
        $collection->delete();

        $activityLogger->log($request->user(), 'collection_deleted', "Deleted collection \"{$name}\".");

        return redirect()->route('collections.index')
            ->with('toast', ['type' => 'info', 'message' => "Collection \"{$name}\" deleted."]);
    }

    public function addTitle(Request $request, Collection $collection, ActivityLogger $activityLogger): RedirectResponse
    {
        $this->authorize('update', $collection);

        $validated = $request->validate([
            'title_id' => ['required', 'integer', 'exists:titles,id'],
        ]);

        $title = Title::query()->findOrFail($validated['title_id']);

        if (! $collection->titles()->where('titles.id', $title->id)->exists()) {
            $nextPos = (int) ($collection->titles()->max('collection_title.position') ?? -1) + 1;
            $collection->titles()->attach($title->id, [
                'position' => $nextPos,
                'added_at' => now(),
            ]);

            $activityLogger->log(
                $request->user(),
                'collection_title_added',
                "Added {$title->title} to collection \"{$collection->name}\".",
                $collection
            );
        }

        return back()->with('toast', ['type' => 'success', 'message' => "{$title->title} added to {$collection->name}."]);
    }

    public function removeTitle(Request $request, Collection $collection, Title $title, ActivityLogger $activityLogger): RedirectResponse
    {
        $this->authorize('update', $collection);
        $collection->titles()->detach($title->id);

        $activityLogger->log(
            $request->user(),
            'collection_title_removed',
            "Removed {$title->title} from collection \"{$collection->name}\".",
            $collection
        );

        return back()->with('toast', ['type' => 'info', 'message' => "{$title->title} removed from collection."]);
    }

    public function reorder(Request $request, Collection $collection): JsonResponse
    {
        $this->authorize('update', $collection);

        $validated = $request->validate([
            'title_ids' => ['required', 'array'],
            'title_ids.*' => ['integer', 'exists:titles,id'],
        ]);

        DB::transaction(function () use ($collection, $validated) {
            foreach (array_values($validated['title_ids']) as $position => $titleId) {
                $collection->titles()->updateExistingPivot((int) $titleId, [
                    'position' => $position,
                ]);
            }
        });

        return response()->json(['ok' => true, 'message' => 'Order saved.']);
    }

    protected function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'collection';
        $slug = $base;
        $counter = 2;

        while (Collection::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
