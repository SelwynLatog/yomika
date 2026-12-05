@extends('layouts.app')

@section('title', 'Catalog')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl sm:text-3xl">Catalog</h1>
            <p class="text-xs sm:text-sm opacity-75 mt-0.5">Browse {{ $titles->total() }} anime &amp; manga titles across your collection and shared archive.</p>
        </div>
        @if (auth()->user()?->isAdmin())
            <a href="{{ route('admin.titles.create') }}" class="glass-btn-primary text-xs">+ Add Catalog Title</a>
        @endif
    </div>

    {{-- Filters --}}
    <form action="{{ route('catalog.index') }}" method="GET" data-auto-submit class="glass-card p-4 mb-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 relative z-20">
        <div class="relative lg:col-span-3"
             x-data="searchSuggest({ url: '{{ route('catalog.suggest') }}', initial: @js(request('q', '')) })"
             @click.outside="open = false">
            <input type="search" aria-label="Search" name="q" x-model="query"
                   @input.debounce.180ms="fetchResults()"
                   @focus="if (items.length) open = true"
                   @keydown.arrow-down.prevent="move(1)"
                   @keydown.arrow-up.prevent="move(-1)"
                   @keydown.escape="open = false"
                   autocomplete="off"
                   placeholder="Title, alt title, creator..." class="glass-input text-sm">

            <div x-show="open && (loading || items.length > 0 || (searched && query.trim().length > 0))" x-cloak x-transition
                 class="glass-strong absolute left-0 mt-2 w-80 sm:w-96 p-2 z-50 rounded-2xl overflow-hidden">
                <div x-show="loading" class="px-3 py-2 text-xs opacity-75">Searching...</div>
                <div x-show="!loading && items.length === 0 && searched" class="px-3 py-2 text-xs opacity-75">No matches found.</div>
                <div x-show="items.length > 0" class="max-h-72 overflow-y-auto space-y-1">
                    <template x-for="(item, idx) in items" :key="item.id">
                        <a :href="item.url"
                           @mouseenter="activeIndex = idx"
                           :class="activeIndex === idx ? 'bg-white/20' : 'hover:bg-white/15'"
                           class="flex items-center gap-3 p-2 rounded-xl transition">
                            <img loading="lazy" decoding="async" :src="item.cover_url" :alt="item.title" class="w-10 h-14 object-cover rounded-lg border border-white/25 shrink-0 shadow-sm">
                            <div class="min-w-0 flex-1">
                                <div class="font-semibold text-sm truncate" x-text="item.title"></div>
                                <div class="text-xs opacity-75 truncate" x-text="item.meta"></div>
                            </div>
                        </a>
                    </template>
                </div>
            </div>
        </div>

        <select aria-label="Media type" name="media_type" class="glass-input lg:col-span-2 text-sm">
            <option value="">All Types</option>
            @foreach (\App\Enums\MediaType::cases() as $mt)
                <option value="{{ $mt->value }}" @selected(request('media_type') === $mt->value)>{{ $mt->label() }}</option>
            @endforeach
        </select>

        <select aria-label="Genre" name="genre" class="glass-input lg:col-span-2 text-sm">
            <option value="">All Genres</option>
            @foreach ($genres as $g)
                <option value="{{ $g->slug }}" @selected(request('genre') === $g->slug)>{{ $g->name }}</option>
            @endforeach
        </select>

        <select aria-label="Format" name="format" class="glass-input lg:col-span-2 text-sm">
            <option value="">All Formats</option>
            @foreach ($formats as $fmt)
                <option value="{{ $fmt }}" @selected(request('format') === $fmt)>{{ $fmt }}</option>
            @endforeach
        </select>

        <select aria-label="Year" name="year" class="glass-input lg:col-span-1 text-sm min-w-[82px]">
            <option value="">Year</option>
            @foreach ($years as $yr)
                <option value="{{ $yr }}" @selected((string) request('year') === (string) $yr)>{{ $yr }}</option>
            @endforeach
        </select>

        <select aria-label="Sort order" name="sort" class="glass-input text-sm lg:col-span-2">
            <option value="popular" @selected($sort === 'popular')>Popular</option>
            <option value="rating" @selected($sort === 'rating')>Top Rated</option>
            <option value="latest" @selected($sort === 'latest')>Recently Added</option>
            <option value="year_desc" @selected($sort === 'year_desc')>Newest Year</option>
            <option value="title_asc" @selected($sort === 'title_asc')>A - Z</option>
        </select>

        <div class="flex items-center justify-end gap-2 sm:col-span-2 lg:col-span-12">
            <button type="submit" class="glass-btn-primary !py-1.5 text-xs">Apply</button>
            <a href="{{ route('catalog.index') }}" class="glass-btn !py-1.5 text-xs">Reset</a>
        </div>
    </form>

    @if ($titles->isEmpty())
        <x-empty-state title="No matching titles" description="Try clearing some filters or searching another keyword." actionLabel="Reset Filters" :actionHref="route('catalog.index')" />
    @else
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
            @foreach ($titles as $title)
                <x-poster-card :title="$title" :entry="$userLibraryMap->get($title->id)" />
            @endforeach
        </div>

        <div class="mt-8">
            {{ $titles->links() }}
        </div>
    @endif
@endsection
