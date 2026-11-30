<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CreatorKind;
use App\Http\Controllers\Controller;
use App\Models\Creator;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CreatorController extends Controller
{
    public function index(Request $request): View
    {
        $query = Creator::query()->withCount('titles');

        if ($q = trim((string) $request->input('q', ''))) {
            $query->where('name', 'like', "%{$q}%");
        }

        if ($kind = $request->input('kind')) {
            if (in_array($kind, CreatorKind::values(), true)) {
                $query->where('kind', $kind);
            }
        }

        $creators = $query->orderBy('name')->paginate(30)->withQueryString();

        return view('admin.creators.index', compact('creators'));
    }

    public function store(Request $request, ActivityLogger $activityLogger): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'kind' => ['required', Rule::enum(CreatorKind::class)],
        ]);

        $name = trim($validated['name']);
        $kind = CreatorKind::from($validated['kind']);

        $exists = Creator::query()
            ->where('name', $name)
            ->where('kind', $kind->value)
            ->exists();

        if ($exists) {
            return back()->withErrors(['name' => "{$name} ({$kind->label()}) already exists."]);
        }

        $creator = Creator::query()->create([
            'name' => $name,
            'kind' => $kind,
            'slug' => $this->uniqueSlug($name . '-' . $kind->value),
        ]);

        $activityLogger->log($request->user(), 'admin_creator_created', "Created {$kind->label()} \"{$creator->name}\".", $creator);

        return back()->with('toast', ['type' => 'success', 'message' => "{$creator->name} added."]);
    }

    public function update(Request $request, Creator $creator, ActivityLogger $activityLogger): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'kind' => ['required', Rule::enum(CreatorKind::class)],
        ]);

        $name = trim($validated['name']);
        $kind = CreatorKind::from($validated['kind']);

        $duplicate = Creator::query()
            ->where('id', '!=', $creator->id)
            ->where('name', $name)
            ->where('kind', $kind->value)
            ->exists();

        if ($duplicate) {
            return back()->withErrors(['name' => "{$name} ({$kind->label()}) already exists."]);
        }

        $creator->update([
            'name' => $name,
            'kind' => $kind,
            'slug' => $this->uniqueSlug($name . '-' . $kind->value, $creator->id),
        ]);

        $activityLogger->log($request->user(), 'admin_creator_updated', "Updated creator \"{$creator->name}\".", $creator);

        return back()->with('toast', ['type' => 'success', 'message' => 'Creator updated.']);
    }

    public function destroy(Request $request, Creator $creator, ActivityLogger $activityLogger): RedirectResponse
    {
        $name = $creator->name;
        $creator->delete();

        $activityLogger->log($request->user(), 'admin_creator_deleted', "Deleted creator \"{$name}\".");

        return back()->with('toast', ['type' => 'info', 'message' => "Deleted {$name}."]);
    }

    protected function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'creator';
        $slug = $base;
        $counter = 2;

        while (Creator::query()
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
