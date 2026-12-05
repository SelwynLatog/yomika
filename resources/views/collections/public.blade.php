@extends('layouts.app')

@section('title', $collection->name)

@section('content')
    <div class="glass-card p-6 mb-6 flex flex-wrap items-start justify-between gap-4">
        <div class="max-w-2xl">
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <span class="glass-badge badge-completed">Public Collection</span>
                <span class="text-xs opacity-80">Curated by {{ $collection->user->name }} (<a href="{{ route('users.show', $collection->user) }}" class="hover:underline">{{ '@' . $collection->user->username }}</a>)</span>
            </div>
            <h1 class="text-2xl sm:text-3xl">{{ $collection->name }}</h1>
            @if ($collection->description)
                <p class="text-sm opacity-85 mt-2">{{ $collection->description }}</p>
            @endif
        </div>

        <div class="flex items-center gap-2">
            @auth
                @if (auth()->id() === $collection->user_id)
                    <a href="{{ route('collections.show', $collection) }}" class="glass-btn-primary text-xs">Manage Collection</a>
                @else
                    <button type="button" @click="$dispatch('open-report', { type: 'collection', id: {{ $collection->id }}, label: @js($collection->name) })" class="glass-btn text-xs">Report</button>
                @endif
            @endauth
        </div>
    </div>

    @if ($collection->titles->isEmpty())
        <x-empty-state title="No titles in this collection yet" description="The curator hasn't added any works yet." />
    @else
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
            @foreach ($collection->titles as $title)
                <x-poster-card :title="$title" :entry="$userLibraryMap->get($title->id)" />
            @endforeach
        </div>
    @endif
@endsection
