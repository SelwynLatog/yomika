@extends('layouts.app')

@section('title', $creator->name)

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <span class="glass-badge mb-2">{{ $creator->kind->label() }}</span>
            <h1 class="text-2xl sm:text-3xl font-extrabold">{{ $creator->name }}</h1>
            <p class="text-xs sm:text-sm opacity-75 mt-0.5">{{ $titles->total() }} cataloged works.</p>
        </div>
        <a href="{{ route('catalog.index') }}" class="glass-btn text-xs">&larr; Back to Catalog</a>
    </div>

    @if ($titles->isEmpty())
        <x-empty-state title="No titles linked yet" description="Titles assigned to this creator will appear here." actionLabel="Browse Catalog" :actionHref="route('catalog.index')" />
    @else
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
            @foreach ($titles as $title)
                <x-poster-card :title="$title" :entry="$userLibraryMap->get($title->id)" />
            @endforeach
        </div>
        <div class="mt-8">{{ $titles->links() }}</div>
    @endif
@endsection
