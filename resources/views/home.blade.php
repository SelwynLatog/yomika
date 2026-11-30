@extends('layouts.app')

@section('title', 'Discover')

@section('content')
    {{-- Hero Card (visionOS music-app inspired layout) --}}
    @if ($heroTitle)
        <section class="glass-card p-5 sm:p-7 mb-8 overflow-hidden relative">
            <div class="grid grid-cols-1 md:grid-cols-[1fr_200px] gap-6 items-center">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2 mb-3">
                        <span class="glass-badge badge-watching">
                            {{ $heroEntry ? 'Continue ' . $heroEntry->status->label() : 'Featured in Catalog' }}
                        </span>
                        @if ($heroTitle->format)
                            <span class="glass-badge">{{ $heroTitle->format }}</span>
                        @endif
                        @if ($heroTitle->release_year)
                            <span class="glass-badge">{{ $heroTitle->release_year }}</span>
                        @endif
                    </div>

                    <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight leading-tight">
                        {{ $heroTitle->title }}
                    </h1>

                    @if ($heroTitle->alternative_title)
                        <p class="text-sm opacity-75 mt-1">{{ $heroTitle->alternative_title }}</p>
                    @endif

                    <p class="text-sm opacity-85 mt-3 line-clamp-3 max-w-2xl">
                        {{ $heroTitle->synopsis ?: 'Not synced yet — open this title to explore progress logs, relations, and reviews.' }}
                    </p>

                    <div class="flex flex-wrap items-center gap-3 mt-5">
                        @if ($heroEntry)
                            @php
                                $hMetric = $heroEntry->activeMetric();
                                $hVal = $heroEntry->currentProgressValue($hMetric);
                                $hTot = $heroEntry->totalProgressTarget($hMetric);
                            @endphp
                            <a href="{{ route('catalog.show', $heroTitle->slug) }}" class="glass-btn-primary">
                                &#9654; Continue ({{ $hMetric->singularLabel() }} {{ $hVal }}/{{ $hTot ?? '?' }})
                            </a>
                        @else
                            <a href="{{ route('catalog.show', $heroTitle->slug) }}" class="glass-btn-primary">
                                &#9654; Explore Title
                            </a>
                        @endif

                        @auth
                            @if (! $heroEntry)
                                <button type="button"
                                        @click="$dispatch('open-quick-add', { titleId: {{ $heroTitle->id }}, titleName: @js($heroTitle->title), mediaType: '{{ $heroTitle->media_type->value }}' })"
                                        class="glass-btn">
                                    + Add to Library
                                </button>
                            @else
                                <a href="{{ route('library.index') }}" class="glass-btn">Open Library</a>
                            @endif
                        @else
                            <a href="{{ route('catalog.index') }}" class="glass-btn">Browse Catalog</a>
                        @endauth
                    </div>
                </div>

                <a href="{{ route('catalog.show', $heroTitle->slug) }}" class="poster-card w-44 md:w-full mx-auto">
                    <img src="{{ $heroTitle->cover_url }}" alt="{{ $heroTitle->title }}">
                </a>
            </div>
        </section>
    @endif

    {{-- Currently In Progress Strip (authenticated) --}}
    @auth
        @if ($inProgressEntries->isNotEmpty())
            <section class="mb-9">
                <div class="flex items-center justify-between mb-3.5">
                    <h2 class="text-lg sm:text-xl font-bold">Currently Watching &amp; Reading</h2>
                    <a href="{{ route('library.index', ['status' => 'watching']) }}" class="text-xs font-semibold underline opacity-80 hover:opacity-100">View Library</a>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                    @foreach ($inProgressEntries as $entry)
                        @if ($entry->title)
                            @php
                                $m = $entry->activeMetric();
                                $v = $entry->currentProgressValue($m);
                                $t = $entry->totalProgressTarget($m);
                            @endphp
                            <div class="glass-card p-3 flex items-center gap-3.5">
                                <a href="{{ route('catalog.show', $entry->title->slug) }}" class="shrink-0">
                                    <img src="{{ $entry->title->cover_url }}" alt="{{ $entry->title->title }}" class="w-14 h-20 object-cover rounded-xl border border-white/25 shadow-sm">
                                </a>
                                <div class="min-w-0 flex-1">
                                    <a href="{{ route('catalog.show', $entry->title->slug) }}" class="font-bold text-sm truncate block hover:underline">
                                        {{ $entry->title->title }}
                                    </a>
                                    <div class="flex items-center gap-2 mt-1">
                                        <x-status-badge :status="$entry->status" class="!text-[10px] !py-0.5 !px-2" />
                                        <span class="text-xs opacity-80">{{ $m->singularLabel() }} {{ $v }}/{{ $t ?? '?' }}</span>
                                    </div>
                                    <x-progress-bar :value="$v" :total="$t" :percent="$entry->progressPercent($m)" class="mt-2" />
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            </section>
        @endif
    @endauth

    {{-- Popular in Library --}}
    <section class="mb-9">
        <div class="flex items-center justify-between mb-3.5">
            <h2 class="text-lg sm:text-xl font-bold">Popular Titles</h2>
            <a href="{{ route('catalog.index', ['sort' => 'popular']) }}" class="text-xs font-semibold underline opacity-80 hover:opacity-100">Browse all</a>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
            @foreach ($popularTitles as $title)
                <x-poster-card :title="$title" :entry="$userLibraryMap->get($title->id)" />
            @endforeach
        </div>
    </section>

    {{-- Top Rated --}}
    <section class="mb-9">
        <div class="flex items-center justify-between mb-3.5">
            <h2 class="text-lg sm:text-xl font-bold">Top Rated</h2>
            <a href="{{ route('catalog.index', ['sort' => 'rating']) }}" class="text-xs font-semibold underline opacity-80 hover:opacity-100">See top rated</a>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
            @foreach ($topRatedTitles as $title)
                <x-poster-card :title="$title" :entry="$userLibraryMap->get($title->id)" />
            @endforeach
        </div>
    </section>

    {{-- Recently Added --}}
    <section class="mb-9">
        <div class="flex items-center justify-between mb-3.5">
            <h2 class="text-lg sm:text-xl font-bold">Recently Added</h2>
            <a href="{{ route('catalog.index', ['sort' => 'latest']) }}" class="text-xs font-semibold underline opacity-80 hover:opacity-100">View latest</a>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
            @foreach ($recentlyAdded as $title)
                <x-poster-card :title="$title" :entry="$userLibraryMap->get($title->id)" />
            @endforeach
        </div>
    </section>

    {{-- Browse by Genre --}}
    @if ($genres->isNotEmpty())
        <section class="mb-9">
            <h2 class="text-lg sm:text-xl font-bold mb-3">Explore by Genre</h2>
            <div class="flex flex-wrap gap-2">
                @foreach ($genres as $genre)
                    <a href="{{ route('genres.show', $genre->slug) }}" class="glass-btn !py-1.5 !px-3.5 text-xs">
                        <span>{{ $genre->name }}</span>
                        <span class="opacity-65">({{ $genre->titles_count }})</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Public Collections & Recent Reviews --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section>
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-lg font-bold">Public Collections</h2>
                @auth
                    <a href="{{ route('collections.index') }}" class="text-xs font-semibold underline opacity-80 hover:opacity-100">All collections</a>
                @endauth
            </div>
            <div class="space-y-3">
                @forelse ($publicCollections as $collection)
                    <a href="{{ route('collections.public', $collection->slug) }}" class="glass-card p-4 flex items-center justify-between gap-4 hover:bg-white/20 transition block">
                        <div class="min-w-0">
                            <div class="font-bold text-sm truncate">{{ $collection->name }}</div>
                            <div class="text-xs opacity-75 mt-0.5">
                                by {{ '@' . $collection->user->username }} &middot; {{ $collection->titles_count }} titles
                            </div>
                        </div>
                        <div class="flex -space-x-2 shrink-0">
                            @foreach ($collection->titles->take(3) as $cTitle)
                                <img src="{{ $cTitle->cover_url }}" alt="{{ $cTitle->title }}" class="w-8 h-12 object-cover rounded-lg border border-white/40 shadow-sm">
                            @endforeach
                        </div>
                    </a>
                @empty
                    <p class="text-xs opacity-75">No public collections yet.</p>
                @endforelse
            </div>
        </section>

        <section>
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-lg font-bold">Community Reviews</h2>
                <a href="{{ route('reviews.public') }}" class="text-xs font-semibold underline opacity-80 hover:opacity-100">Read all reviews</a>
            </div>
            <div class="space-y-3">
                @forelse ($publicReviews as $review)
                    <div class="glass-card p-4">
                        <div class="flex items-center justify-between gap-2 text-xs opacity-80">
                            <span class="font-semibold">{{ '@' . $review->user->username }}</span>
                            <div class="flex items-center gap-2">
                                @if ($review->rating)
                                    <span class="font-bold text-[#22e564]">★ {{ $review->rating }}/10</span>
                                @endif
                                <span>{{ $review->entry_date?->format('M j, Y') }}</span>
                            </div>
                        </div>
                        <div class="font-bold text-sm mt-1">{{ $review->heading }}</div>
                        @if ($review->title)
                            <a href="{{ route('catalog.show', $review->title->slug) }}" class="text-xs underline opacity-80">{{ $review->title->title }}</a>
                        @endif
                        <p class="text-xs opacity-85 mt-1.5 line-clamp-2">{{ $review->body }}</p>
                    </div>
                @empty
                    <p class="text-xs opacity-75">No public reviews yet.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
