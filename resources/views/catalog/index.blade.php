@extends('layouts.app')

@section('title', 'Catalog')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold">Catalog</h1>
            <p class="text-xs sm:text-sm opacity-75 mt-0.5">Browse {{ $titles->total() }} anime &amp; manga titles across your collection and shared archive.</p>
        </div>
        @if (auth()->user()?->isAdmin())
            <a href="{{ route('admin.titles.create') }}" class="glass-btn-primary text-xs">+ Add Catalog Title</a>
        @endif
    </div>

    {{-- Filters --}}
    <form action="{{ route('catalog.index') }}" method="GET" class="glass-card p-4 mb-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Title, alt title, creator..." class="glass-input lg:col-span-3 text-sm">

        <select name="media_type" class="glass-input lg:col-span-2 text-sm">
            <option value="">All Types</option>
            @foreach (\App\Enums\MediaType::cases() as $mt)
                <option value="{{ $mt->value }}" @selected(request('media_type') === $mt->value)>{{ $mt->label() }}</option>
            @endforeach
        </select>

        <select name="genre" class="glass-input lg:col-span-2 text-sm">
            <option value="">All Genres</option>
            @foreach ($genres as $g)
                <option value="{{ $g->slug }}" @selected(request('genre') === $g->slug)>{{ $g->name }}</option>
            @endforeach
        </select>

        <select name="format" class="glass-input lg:col-span-1 text-sm">
            <option value="">Format</option>
            @foreach ($formats as $fmt)
                <option value="{{ $fmt }}" @selected(request('format') === $fmt)>{{ $fmt }}</option>
            @endforeach
        </select>

        <select name="year" class="glass-input lg:col-span-1 text-sm">
            <option value="">Year</option>
            @foreach ($years as $yr)
                <option value="{{ $yr }}" @selected((string) request('year') === (string) $yr)>{{ $yr }}</option>
            @endforeach
        </select>

        <div class="flex gap-2 lg:col-span-3">
            <select name="sort" class="glass-input text-sm flex-1 min-w-[115px]">
                <option value="popular" @selected($sort === 'popular')>Popular</option>
                <option value="rating" @selected($sort === 'rating')>Top Rated</option>
                <option value="latest" @selected($sort === 'latest')>Recently Added</option>
                <option value="year_desc" @selected($sort === 'year_desc')>Newest Year</option>
                <option value="title_asc" @selected($sort === 'title_asc')>A - Z</option>
            </select>
            <button type="submit" class="glass-btn-primary !px-4 text-xs shrink-0">Filter</button>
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
