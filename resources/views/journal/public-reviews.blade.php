@extends('layouts.app')

@section('title', 'Community Reviews')

@section('content')
    @auth
        <x-section-nav section="journal" />
    @endauth

    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl sm:text-3xl">Community Reviews</h1>
            <p class="text-xs sm:text-sm opacity-75 mt-0.5">Public anime &amp; manga reviews shared across YOMIKA.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @auth
                <nav class="glass-pill p-1 flex items-center gap-1" aria-label="Whose reviews">
                    @foreach (['Everyone' => false, 'Following' => true] as $label => $onlyFollowing)
                        <a href="{{ route('reviews.public', array_filter(['q' => request('q'), 'following' => $onlyFollowing ? 1 : null])) }}"
                           @if (request()->boolean('following') === $onlyFollowing) aria-current="page" @endif
                           class="px-3 py-1 rounded-full text-xs font-semibold transition {{ request()->boolean('following') === $onlyFollowing ? 'bg-white/25' : '' }}">{{ $label }}</a>
                    @endforeach
                </nav>
            @endauth
            <form action="{{ route('reviews.public') }}" method="GET" class="flex items-center gap-2">
                @if (request()->boolean('following'))
                    <input type="hidden" name="following" value="1">
                @endif
                <input type="search" aria-label="Search" name="q" value="{{ request('q') }}" placeholder="Search reviews or titles..." class="glass-input text-sm !py-1.5">
                <button type="submit" class="glass-btn text-xs">Search</button>
            </form>
        </div>
    </div>

    @if ($reviews->isEmpty())
        @if (request()->boolean('following'))
            <x-empty-state title="Nothing from people you follow yet" description="Follow members from their profile, or switch to Everyone." />
        @else
            <x-empty-state title="No public reviews match" description="Try another search or share the first public review." />
        @endif
    @else
        <div class="space-y-4">
            @foreach ($reviews as $review)
                <article class="glass-card p-5" x-data="{ reveal: {{ $review->contains_spoilers ? 'false' : 'true' }} }">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs opacity-80">
                        <div class="flex items-center gap-2">
                            <span class="font-bold">{{ $review->user->name }} (<a href="{{ route('users.show', $review->user) }}" class="hover:underline">{{ '@' . $review->user->username }}</a>)</span>
                            <span>&middot; {{ $review->entry_date?->format('M j, Y') }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            @if ($review->rating)
                                <span class="glass-badge badge-completed">★ {{ $review->rating }}/10</span>
                            @endif
                            @if ($review->contains_spoilers)
                                <span class="glass-badge badge-dropped">Spoilers</span>
                            @endif
                            @auth
                                @if ((int) $review->user_id !== (int) auth()->id())
                                    <button type="button"
                                            @click="$dispatch('open-report', { type: 'journal_entry', id: {{ $review->id }}, label: @js($review->heading) })"
                                            class="underline opacity-75 hover:opacity-100">Report</button>
                                @endif
                            @endauth
                        </div>
                    </div>

                    <div class="flex items-start gap-4 mt-3">
                        @if ($review->title)
                            <a href="{{ route('catalog.show', $review->title->slug) }}" class="shrink-0">
                                <img loading="lazy" decoding="async" src="{{ $review->title->cover_url }}" alt="{{ $review->title->title }}" class="w-14 h-20 object-cover rounded-xl border border-white/25 shadow-sm">
                            </a>
                        @endif
                        <div class="min-w-0 flex-1">
                            <h2 class="text-lg font-bold">{{ $review->heading }}</h2>
                            @if ($review->title)
                                <a href="{{ route('catalog.show', $review->title->slug) }}" class="text-xs underline opacity-80">{{ $review->title->title }}</a>
                            @endif
                            <p class="font-editorial whitespace-pre-line mt-2 transition" :class="!reveal && 'blur-xs select-none'">{{ $review->body }}</p>
                            @if ($review->contains_spoilers)
                                <button type="button" x-show="!reveal" @click="reveal = true" class="mt-2 glass-btn text-xs">Reveal Spoilers</button>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-6">{{ $reviews->links() }}</div>
    @endif
@endsection
