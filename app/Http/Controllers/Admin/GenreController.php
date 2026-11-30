<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Genre;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;

class GenreController extends Controller
{
    public function index(Request $request): View
    {
        $query = Genre::query()->withCount('titles');

        if ($q = trim((string) $request->input('q', ''))) {
            $query->where('name', 'like', "%{$q}%");
        }

        $genres = $query->orderBy('name')->paginate(30)->withQueryString();

        return view('admin.genres.index', compact('genres'));
    }

    public function store(Request $request, ActivityLogger $activityLogger): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:genres,name'],
        ]);

        $name = trim($validated['name']);
        $slug = $this->uniqueSlug($name);

        $genre = Genre::query()->create([
            'name' => $name,
            'slug' => $slug,
        ]);

        $activityLogger->log($request->user(), 'admin_genre_created', "Created genre \"{$genre->name}\".", $genre);

        Cache::forget('home_discover_v1');
        Cache::forget('catalog_filter_meta_v1');

        return back()->with('toast', ['type' => 'success', 'message' => "Genre \"{$genre->name}\" added."]);
    }

    public function update(Request $request, Genre $genre, ActivityLogger $activityLogger): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', "unique:genres,name,{$genre->id}"],
        ]);

        $name = trim($validated['name']);
        $genre->update([
            'name' => $name,
            'slug' => $this->uniqueSlug($name, $genre->id),
        ]);

        $activityLogger->log($request->user(), 'admin_genre_updated', "Updated genre \"{$genre->name}\".", $genre);

        Cache::forget('home_discover_v1');
        Cache::forget('catalog_filter_meta_v1');

        return back()->with('toast', ['type' => 'success', 'message' => 'Genre updated.']);
    }

    public function destroy(Request $request, Genre $genre, ActivityLogger $activityLogger): RedirectResponse
    {
        $name = $genre->name;
        $genre->delete();

        $activityLogger->log($request->user(), 'admin_genre_deleted', "Deleted genre \"{$name}\".");

        Cache::forget('home_discover_v1');
        Cache::forget('catalog_filter_meta_v1');

        return back()->with('toast', ['type' => 'info', 'message' => "Genre \"{$name}\" deleted."]);
    }

    protected function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'genre';
        $slug = $base;
        $counter = 2;

        while (Genre::query()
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
