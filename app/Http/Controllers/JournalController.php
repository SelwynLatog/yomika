<?php

namespace App\Http\Controllers;

use App\Enums\JournalKind;
use App\Http\Requests\JournalEntryRequest;
use App\Models\JournalEntry;
use App\Models\Title;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JournalController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $query = JournalEntry::query()
            ->forUser($user)
            ->with('title');

        if ($kind = $request->input('kind')) {
            if (in_array($kind, JournalKind::values(), true)) {
                $query->where('kind', $kind);
            }
        }

        if ($titleId = $request->input('title_id')) {
            $query->where('title_id', (int) $titleId);
        }

        if ($year = $request->input('year')) {
            $query->whereYear('entry_date', (int) $year);
        }

        if ($q = trim((string) $request->input('q', ''))) {
            $query->where(function ($sq) use ($q) {
                $sq->where('heading', 'like', "%{$q}%")
                    ->orWhere('body', 'like', "%{$q}%");
            });
        }

        $entries = $query->orderByDesc('entry_date')->orderByDesc('id')->paginate(15)->withQueryString();

        $titles = Title::query()
            ->whereIn('id', JournalEntry::query()->forUser($user)->whereNotNull('title_id')->select('title_id'))
            ->orderBy('title')
            ->get(['id', 'title']);
        $years = JournalEntry::query()
            ->forUser($user)
            ->pluck('entry_date')
            ->filter()
            ->map(fn ($d) => (int) $d->year)
            ->unique()
            ->sortDesc()
            ->values();

        return view('journal.index', compact('entries', 'titles', 'years'));
    }

    public function publicReviews(Request $request): View
    {
        $query = JournalEntry::query()
            ->publicReviews()
            ->with(['user', 'title']);

        if ($q = trim((string) $request->input('q', ''))) {
            $query->where(function ($sq) use ($q) {
                $sq->where('heading', 'like', "%{$q}%")
                    ->orWhere('body', 'like', "%{$q}%")
                    ->orWhereHas('title', fn ($tq) => $tq->where('title', 'like', "%{$q}%"));
            });
        }

        if ($request->boolean('following') && $request->user()) {
            $query->whereIn('user_id', $request->user()->following()->select('users.id'));
        }

        $reviews = $query->orderByDesc('entry_date')->orderByDesc('id')->paginate(15)->withQueryString();

        return view('journal.public-reviews', compact('reviews'));
    }

    public function create(Request $request): View
    {
        $selectedTitle = Title::query()->find($request->old('title_id', $request->integer('title_id') ?: null));

        return view('journal.create', compact('selectedTitle'));
    }

    public function store(JournalEntryRequest $request, ActivityLogger $activityLogger): RedirectResponse
    {
        $kind = JournalKind::from($request->string('kind')->value());
        $isPublic = $kind === JournalKind::Review && $request->boolean('is_public');

        $entry = JournalEntry::query()->create([
            'user_id' => $request->user()->id,
            'title_id' => $request->filled('title_id') ? $request->integer('title_id') : null,
            'kind' => $kind,
            'heading' => $request->string('heading')->trim()->value(),
            'body' => $request->string('body')->trim()->value(),
            'rating' => $request->filled('rating') ? $request->integer('rating') : null,
            'contains_spoilers' => $request->boolean('contains_spoilers'),
            'is_public' => $isPublic,
            'entry_date' => $request->input('entry_date'),
        ]);

        $activityLogger->log(
            $request->user(),
            'journal_created',
            "Wrote {$kind->label()}: \"{$entry->heading}\".",
            $entry
        );

        return redirect()->route('journal.index')
            ->with('toast', ['type' => 'success', 'message' => "{$kind->label()} saved."]);
    }

    public function edit(Request $request, JournalEntry $journalEntry): View
    {
        $this->authorize('update', $journalEntry);
        $selectedTitle = Title::query()->find($request->old('title_id', $journalEntry->title_id));

        return view('journal.edit', compact('journalEntry', 'selectedTitle'));
    }

    public function update(JournalEntryRequest $request, JournalEntry $journalEntry, ActivityLogger $activityLogger): RedirectResponse
    {
        $this->authorize('update', $journalEntry);

        $kind = JournalKind::from($request->string('kind')->value());
        $isPublic = $kind === JournalKind::Review && $request->boolean('is_public');

        $journalEntry->update([
            'title_id' => $request->filled('title_id') ? $request->integer('title_id') : null,
            'kind' => $kind,
            'heading' => $request->string('heading')->trim()->value(),
            'body' => $request->string('body')->trim()->value(),
            'rating' => $request->filled('rating') ? $request->integer('rating') : null,
            'contains_spoilers' => $request->boolean('contains_spoilers'),
            'is_public' => $isPublic,
            'entry_date' => $request->input('entry_date'),
        ]);

        $activityLogger->log($request->user(), 'journal_updated', "Updated {$kind->label()}: \"{$journalEntry->heading}\".", $journalEntry);

        return redirect()->route('journal.index')
            ->with('toast', ['type' => 'success', 'message' => 'Entry updated.']);
    }

    public function destroy(Request $request, JournalEntry $journalEntry, ActivityLogger $activityLogger): RedirectResponse
    {
        $this->authorize('delete', $journalEntry);
        $heading = $journalEntry->heading;
        $journalEntry->delete();

        $activityLogger->log($request->user(), 'journal_deleted', "Deleted journal entry \"{$heading}\".");

        return redirect()->route('journal.index')
            ->with('toast', ['type' => 'info', 'message' => 'Entry deleted.']);
    }
}
