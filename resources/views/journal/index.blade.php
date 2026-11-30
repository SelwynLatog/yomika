@extends('layouts.app')

@section('title', 'Journal & Reviews')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold">Journal &amp; Reviews</h1>
            <p class="text-xs sm:text-sm opacity-75 mt-0.5">Chronological notes, full reviews, and saved moments across your reading and watching.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('reviews.public') }}" class="glass-btn text-xs">Community Reviews</a>
            <a href="{{ route('journal.create') }}" class="glass-btn-primary text-xs">+ New Entry</a>
        </div>
    </div>

    <form action="{{ route('journal.index') }}" method="GET" class="glass-card p-4 mb-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search heading or text..." class="glass-input text-sm">

        <select name="kind" class="glass-input text-sm">
            <option value="">All Kinds</option>
            @foreach (\App\Enums\JournalKind::cases() as $kind)
                <option value="{{ $kind->value }}" @selected(request('kind') === $kind->value)>{{ $kind->label() }}</option>
            @endforeach
        </select>

        <select name="title_id" class="glass-input text-sm">
            <option value="">All Titles</option>
            @foreach ($titles as $t)
                <option value="{{ $t->id }}" @selected((string) request('title_id') === (string) $t->id)>{{ $t->title }}</option>
            @endforeach
        </select>

        <select name="year" class="glass-input text-sm">
            <option value="">All Years</option>
            @foreach ($years as $yr)
                <option value="{{ $yr }}" @selected((string) request('year') === (string) $yr)>{{ $yr }}</option>
            @endforeach
        </select>

        <div class="flex gap-2">
            <button type="submit" class="glass-btn-primary flex-1 text-xs">Filter</button>
            <a href="{{ route('journal.index') }}" class="glass-btn text-xs">Reset</a>
        </div>
    </form>

    @if ($entries->isEmpty())
        <x-empty-state title="No journal entries yet" description="Record thoughts, spoiler-tagged impressions, or public reviews." actionLabel="Write First Entry" :actionHref="route('journal.create')" />
    @else
        <div class="space-y-4">
            @foreach ($entries as $entry)
                <article class="glass-card p-5" x-data="{ reveal: {{ $entry->contains_spoilers ? 'false' : 'true' }} }">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="glass-badge {{ $entry->kind === \App\Enums\JournalKind::Review ? 'badge-completed' : ($entry->kind === \App\Enums\JournalKind::Moment ? 'badge-watching' : 'badge-reading') }}">
                                {{ $entry->kind->label() }}
                            </span>
                            @if ($entry->is_public)
                                <span class="glass-badge badge-plan">Public</span>
                            @else
                                <span class="glass-badge">Private</span>
                            @endif
                            @if ($entry->rating)
                                <span class="glass-badge badge-completed">★ {{ $entry->rating }}/10</span>
                            @endif
                            <span class="opacity-75">{{ $entry->entry_date?->format('M j, Y') }}</span>
                        </div>
                        <div class="flex items-center gap-2 text-xs">
                            <a href="{{ route('journal.edit', $entry) }}" class="glass-btn !py-1 !px-3 text-xs">Edit</a>
                            <form action="{{ route('journal.destroy', $entry) }}" method="POST" onsubmit="return confirm('Delete this entry?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="glass-btn !py-1 !px-3 text-xs text-rose-200">Delete</button>
                            </form>
                        </div>
                    </div>

                    <div class="flex items-start gap-4 mt-3">
                        @if ($entry->title)
                            <a href="{{ route('catalog.show', $entry->title->slug) }}" class="shrink-0 hidden sm:block">
                                <img src="{{ $entry->title->cover_url }}" alt="{{ $entry->title->title }}" class="w-14 h-20 object-cover rounded-xl border border-white/25 shadow-sm">
                            </a>
                        @endif
                        <div class="min-w-0 flex-1">
                            <h2 class="text-lg font-bold">{{ $entry->heading }}</h2>
                            @if ($entry->title)
                                <a href="{{ route('catalog.show', $entry->title->slug) }}" class="text-xs underline opacity-80">{{ $entry->title->title }}</a>
                            @endif
                            <div class="mt-2">
                                <p class="text-sm leading-relaxed whitespace-pre-line transition" :class="!reveal && 'blur-xs select-none'">{{ $entry->body }}</p>
                                @if ($entry->contains_spoilers)
                                    <button type="button" x-show="!reveal" @click="reveal = true" class="mt-2 glass-btn text-xs">Reveal Spoilers</button>
                                @endif
                            </div>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-6">{{ $entries->links() }}</div>
    @endif
@endsection
