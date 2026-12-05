@extends('layouts.app')

@section('title', 'Edit Journal Entry')

@section('content')
    <div class="max-w-2xl mx-auto" x-data="{ kind: '{{ old('kind', $journalEntry->kind->value) }}' }">
        <div class="flex items-center justify-between mb-5">
            <h1 class="text-2xl font-extrabold">Edit Entry</h1>
            <a href="{{ route('journal.index') }}" class="glass-btn text-xs">&larr; Back</a>
        </div>

        <form action="{{ route('journal.update', $journalEntry) }}" method="POST" class="glass-card p-6 space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="journal-kind" class="field-label">Entry Kind</label>
                    <select id="journal-kind" name="kind" x-model="kind" class="glass-input text-sm">
                        @foreach (\App\Enums\JournalKind::cases() as $k)
                            <option value="{{ $k->value }}" @selected($journalEntry->kind === $k)>{{ $k->label() }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="kind" />
                </div>
                <div>
                    <label for="journal-entry-date" class="field-label">Entry Date</label>
                    <input id="journal-entry-date" type="date" name="entry_date" value="{{ old('entry_date', $journalEntry->entry_date?->format('Y-m-d')) }}" required class="glass-input text-sm">
                    <x-field-error name="entry_date" />
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <label for="journal-title-id" class="field-label">Title (optional)</label>
                    <select id="journal-title-id" name="title_id" class="glass-input text-sm">
                        <option value="">General Entry</option>
                        @foreach ($titles as $t)
                            <option value="{{ $t->id }}" @selected((string) old('title_id', $journalEntry->title_id) === (string) $t->id)>
                                {{ $t->title }} {{ $t->format ? "({$t->format})" : '' }}
                            </option>
                        @endforeach
                    </select>
                    <x-field-error name="title_id" />
                </div>
                <div>
                    <label for="journal-rating" class="field-label">Score (1-10)</label>
                    <select id="journal-rating" name="rating" class="glass-input text-sm">
                        <option value="">No Score</option>
                        @for ($r = 10; $r >= 1; $r--)
                            <option value="{{ $r }}" @selected((string) old('rating', $journalEntry->rating) === (string) $r)>{{ $r }} / 10</option>
                        @endfor
                    </select>
                    <x-field-error name="rating" />
                </div>
            </div>

            <div>
                <label for="journal-heading" class="field-label">Heading</label>
                <input id="journal-heading" type="text" name="heading" value="{{ old('heading', $journalEntry->heading) }}" required class="glass-input">
                <x-field-error name="heading" />
            </div>

            <div>
                <label for="journal-body" class="field-label">Body</label>
                <textarea id="journal-body" name="body" rows="5" required class="glass-input">{{ old('body', $journalEntry->body) }}</textarea>
                <x-field-error name="body" />
            </div>

            <div class="space-y-1 pt-1">
                <x-toggle name="contains_spoilers" :checked="old('contains_spoilers', $journalEntry->contains_spoilers)" label="Contains Spoilers" description="Blur text until explicitly revealed." />
                <div x-show="kind === 'review'">
                    <x-toggle name="is_public" :checked="old('is_public', $journalEntry->is_public)" label="Publish Publicly" description="Only Reviews can be visible to the community." />
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('journal.index') }}" class="glass-btn">Cancel</a>
                <button type="submit" class="glass-btn-primary">Update Entry</button>
            </div>
        </form>
    </div>
@endsection
