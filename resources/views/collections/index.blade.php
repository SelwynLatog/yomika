@extends('layouts.app')

@section('title', 'Collections')

@section('content')
    <x-section-nav section="library" />

    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl sm:text-3xl">Collections</h1>
            <p class="text-xs sm:text-sm opacity-75 mt-0.5">Curate themed lists independently of your personal library status.</p>
        </div>
        <a href="{{ route('collections.create') }}" class="glass-btn-primary">+ New Collection</a>
    </div>

    <h2 class="text-lg font-bold mb-3">My Collections</h2>
    @if ($myCollections->isEmpty())
        <x-empty-state title="No collections yet" description="Bundle your favorite psychological thrillers, comfort shows, or top reads." actionLabel="Create Collection" :actionHref="route('collections.create')" />
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-8">
            @foreach ($myCollections as $collection)
                <a href="{{ route('collections.show', $collection) }}" class="glass-card p-5 hover:bg-white/20 transition flex flex-col justify-between gap-4">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="glass-badge {{ $collection->is_public ? 'badge-completed' : 'badge-plan' }} !text-xs">
                                {{ $collection->is_public ? 'Public' : 'Private' }}
                            </span>
                            <span class="text-xs opacity-75">{{ $collection->titles_count }} titles</span>
                        </div>
                        <h3 class="text-lg font-bold mt-2">{{ $collection->name }}</h3>
                        @if ($collection->description)
                            <p class="text-xs opacity-75 mt-1 line-clamp-2">{{ $collection->description }}</p>
                        @endif
                    </div>
                    <div class="flex -space-x-2">
                        @foreach ($collection->titles->take(4) as $cTitle)
                            <img loading="lazy" decoding="async" src="{{ $cTitle->cover_url }}" alt="{{ $cTitle->title }}" class="w-11 h-16 object-cover rounded-lg border border-white/35 shadow-sm">
                        @endforeach
                    </div>
                </a>
            @endforeach
        </div>
        <div class="mb-8">{{ $myCollections->links() }}</div>
    @endif

    @if ($communityCollections->isNotEmpty())
        <h2 class="text-lg font-bold mb-3">Community Public Collections</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($communityCollections as $collection)
                <a href="{{ route('collections.public', $collection->slug) }}" class="glass-card p-5 hover:bg-white/20 transition flex flex-col justify-between gap-4">
                    <div>
                        <div class="flex items-center justify-between gap-2 text-xs opacity-75">
                            <span>by {{ '@' . $collection->user->username }}</span>
                            <span>{{ $collection->titles_count }} titles</span>
                        </div>
                        <h3 class="text-lg font-bold mt-2">{{ $collection->name }}</h3>
                        @if ($collection->description)
                            <p class="text-xs opacity-75 mt-1 line-clamp-2">{{ $collection->description }}</p>
                        @endif
                    </div>
                    <div class="flex -space-x-2">
                        @foreach ($collection->titles->take(4) as $cTitle)
                            <img loading="lazy" decoding="async" src="{{ $cTitle->cover_url }}" alt="{{ $cTitle->title }}" class="w-11 h-16 object-cover rounded-lg border border-white/35 shadow-sm">
                        @endforeach
                    </div>
                </a>
            @endforeach
        </div>
        <div class="mt-6">{{ $communityCollections->links() }}</div>
    @endif
@endsection
