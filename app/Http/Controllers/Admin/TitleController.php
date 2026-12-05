<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MediaType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TitleRelationRequest;
use App\Http\Requests\Admin\TitleRequest;
use App\Models\Creator;
use App\Models\Genre;
use App\Models\Title;
use App\Models\TitleRelation;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TitleController extends Controller
{
    public function index(Request $request): View
    {
        $query = Title::query()
            ->when($request->boolean('archived'), fn ($q) => $q->onlyTrashed())
            ->withCount('libraryEntries');

        if ($q = trim((string) $request->input('q', ''))) {
            $query->where(function ($sq) use ($q) {
                $sq->where('title', 'like', "%{$q}%")
                    ->orWhere('alternative_title', 'like', "%{$q}%")
                    ->orWhere('slug', 'like', "%{$q}%");
            });
        }

        if ($mediaType = $request->input('media_type')) {
            if (in_array($mediaType, MediaType::values(), true)) {
                $query->where('media_type', $mediaType);
            }
        }

        $titles = $query->orderByDesc('id')->paginate(25)->withQueryString();

        return view('admin.titles.index', compact('titles'));
    }

    public function create(): View
    {
        $genres = Genre::query()->orderBy('name')->get();
        $creators = Creator::query()->orderBy('kind')->orderBy('name')->get();

        return view('admin.titles.create', compact('genres', 'creators'));
    }

    public function store(TitleRequest $request, ActivityLogger $activityLogger): RedirectResponse
    {
        $titleText = $request->string('title')->trim()->value();
        $slug = $request->filled('slug')
            ? $this->uniqueSlug($request->string('slug')->value())
            : $this->uniqueSlug($titleText);

        $coverPath = null;
        if ($request->hasFile('cover')) {
            $coverPath = $request->file('cover')->store('covers', 'public');
        }

        $title = DB::transaction(function () use ($request, $titleText, $slug, $coverPath, $activityLogger) {
            $title = Title::query()->create([
                'title' => $titleText,
                'slug' => $slug,
                'alternative_title' => $request->input('alternative_title'),
                'media_type' => $request->input('media_type'),
                'synopsis' => $request->input('synopsis'),
                'cover_path' => $coverPath,
                'release_year' => $request->input('release_year'),
                'format' => $request->input('format'),
                'publication_status' => $request->input('publication_status'),
                'episodes_total' => $request->input('episodes_total'),
                'chapters_total' => $request->input('chapters_total'),
                'volumes_total' => $request->input('volumes_total'),
                'mal_id' => $request->input('mal_id'),
                'mal_kind' => $request->input('mal_kind'),
                'created_by' => $request->user()->id,
            ]);

            $title->genres()->sync($request->input('genres', []));
            $title->creators()->sync($request->input('creators', []));

            $activityLogger->log($request->user(), 'admin_title_created', "Created catalog title \"{$title->title}\".", $title);

            return $title;
        });

        return redirect()->route('admin.titles.edit', $title)
            ->with('toast', ['type' => 'success', 'message' => "Created \"{$title->title}\"."]);
    }

    public function edit(Title $title): View
    {
        $title->load(['genres', 'creators', 'relationsFrom.relatedTitle', 'relationsTo.title']);
        $genres = Genre::query()->orderBy('name')->get();
        $creators = Creator::query()->orderBy('kind')->orderBy('name')->get();
        $relatedTitles = $title->allRelatedTitles();

        return view('admin.titles.edit', compact('title', 'genres', 'creators', 'relatedTitles'));
    }

    public function update(TitleRequest $request, Title $title, ActivityLogger $activityLogger): RedirectResponse
    {
        $titleText = $request->string('title')->trim()->value();
        $slug = $request->filled('slug')
            ? $this->uniqueSlug($request->string('slug')->value(), $title->id)
            : $title->slug;

        $coverPath = $title->cover_path;
        if ($request->hasFile('cover')) {
            if ($coverPath && Storage::disk('public')->exists($coverPath)) {
                Storage::disk('public')->delete($coverPath);
            }
            $coverPath = $request->file('cover')->store('covers', 'public');
        }

        DB::transaction(function () use ($request, $title, $titleText, $slug, $coverPath, $activityLogger) {
            $title->update([
                'title' => $titleText,
                'slug' => $slug,
                'alternative_title' => $request->input('alternative_title'),
                'media_type' => $request->input('media_type'),
                'synopsis' => $request->input('synopsis'),
                'cover_path' => $coverPath,
                'release_year' => $request->input('release_year'),
                'format' => $request->input('format'),
                'publication_status' => $request->input('publication_status'),
                'episodes_total' => $request->input('episodes_total'),
                'chapters_total' => $request->input('chapters_total'),
                'volumes_total' => $request->input('volumes_total'),
                'mal_id' => $request->input('mal_id'),
                'mal_kind' => $request->input('mal_kind'),
            ]);

            $title->genres()->sync($request->input('genres', []));
            $title->creators()->sync($request->input('creators', []));

            $activityLogger->log($request->user(), 'admin_title_updated', "Updated catalog title \"{$title->title}\".", $title);
        });

        return redirect()->route('admin.titles.edit', $title)
            ->with('toast', ['type' => 'success', 'message' => 'Catalog title updated.']);
    }

    public function destroy(Request $request, Title $title, ActivityLogger $activityLogger): RedirectResponse
    {
        $name = $title->title;
        $title->delete();

        $activityLogger->log($request->user(), 'admin_title_deleted', "Archived catalog title \"{$name}\".", $title);

        return redirect()->route('admin.titles.index')
            ->with('toast', ['type' => 'info', 'message' => "\"{$name}\" moved to archive."]);
    }

    public function restore(Request $request, Title $title, ActivityLogger $activityLogger): RedirectResponse
    {
        $title->restore();

        $activityLogger->log($request->user(), 'admin_title_restored', "Restored catalog title \"{$title->title}\".", $title);

        return redirect()->route('admin.titles.index')
            ->with('toast', ['type' => 'success', 'message' => "\"{$title->title}\" is back in the catalog."]);
    }

    public function storeRelation(TitleRelationRequest $request, Title $title, ActivityLogger $activityLogger): RedirectResponse
    {
        $relatedId = $request->integer('related_title_id');
        if ($relatedId === (int) $title->id) {
            return back()->with('toast', ['type' => 'error', 'message' => 'A title cannot relate to itself.']);
        }

        TitleRelation::query()->firstOrCreate([
            'title_id' => $title->id,
            'related_title_id' => $relatedId,
            'relation_type' => $request->input('relation_type'),
        ]);

        $activityLogger->log($request->user(), 'admin_relation_added', "Added relation on \"{$title->title}\".", $title);

        return back()->with('toast', ['type' => 'success', 'message' => 'Relation added.']);
    }

    public function destroyRelation(Request $request, Title $title, TitleRelation $titleRelation, ActivityLogger $activityLogger): RedirectResponse
    {
        if ((int) $titleRelation->title_id !== (int) $title->id && (int) $titleRelation->related_title_id !== (int) $title->id) {
            abort(404);
        }

        $titleRelation->delete();
        $activityLogger->log($request->user(), 'admin_relation_removed', "Removed relation on \"{$title->title}\".", $title);

        return back()->with('toast', ['type' => 'info', 'message' => 'Relation removed.']);
    }

    protected function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'title';
        $slug = $base;
        $counter = 2;

        while (Title::withTrashed()
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where('slug', $slug)
            ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
