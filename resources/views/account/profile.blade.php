@extends('layouts.app')

@section('title', $user->name)

@section('content')
    <div class="glass-card p-6 mb-7 flex flex-wrap items-center justify-between gap-5">
        <div class="flex items-center gap-4">
            <img loading="lazy" decoding="async" src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="w-20 h-20 rounded-full object-cover border-2 border-white/45 shadow-lg">
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-2xl">{{ $user->name }}</h1>
                    <span class="glass-badge">{{ $user->role->label() }}</span>
                </div>
                <div class="text-xs opacity-75">{{ '@' . $user->username }} &middot; Joined {{ $user->created_at?->format('M Y') }}</div>
                @if ($user->bio)
                    <p class="text-sm opacity-90 mt-2 max-w-xl">{{ $user->bio }}</p>
                @endif
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('stats.index') }}" class="glass-btn text-xs">Stats</a>
            <a href="{{ route('settings.edit') }}" class="glass-btn-primary text-xs">Edit Profile</a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2">
            <h2 class="text-lg font-bold mb-3">Favorites</h2>
            @if ($favorites->isEmpty())
                <x-empty-state title="No favorites yet" description="Star titles you love from your library or title page." />
            @else
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
                    @foreach ($favorites as $fav)
                        @if ($fav->title)
                            <x-poster-card :title="$fav->title" :entry="$fav" />
                        @endif
                    @endforeach
                </div>
            @endif
        </div>

        <div class="space-y-6">
            <div class="glass-card p-5">
                <h2 class="text-base font-bold mb-3">Collections</h2>
                <div class="space-y-2">
                    @forelse ($collections as $col)
                        <a href="{{ route('collections.show', $col) }}" class="block p-3 rounded-xl bg-white/10 hover:bg-white/20 transition text-xs">
                            <div class="font-bold">{{ $col->name }}</div>
                            <div class="opacity-75 mt-0.5">{{ $col->titles_count }} titles &middot; {{ $col->is_public ? 'Public' : 'Private' }}</div>
                        </a>
                    @empty
                        <p class="text-xs opacity-75">No collections created yet.</p>
                    @endforelse
                </div>
            </div>

            <div class="glass-card p-5">
                <h2 class="text-base font-bold mb-3">Recent Activity</h2>
                <div class="space-y-2 text-xs">
                    @forelse ($recentActivity as $act)
                        <div class="py-1.5 border-b border-white/10">
                            <div>{{ $act->description }}</div>
                            <div class="opacity-65 text-xs">{{ $act->created_at?->diffForHumans() }}</div>
                        </div>
                    @empty
                        <p class="opacity-75">No recent activity.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
