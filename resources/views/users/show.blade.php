@extends('layouts.app')

@section('title', $user->name)

@section('content')
    @php($isOwnProfile = auth()->id() === $user->id)

    <div class="glass-card p-6 mb-7 flex flex-wrap items-center justify-between gap-5">
        <div class="flex items-center gap-4">
            <img loading="lazy" decoding="async" src="{{ $user->avatar_url }}" alt="" class="w-20 h-20 rounded-full object-cover border-2 border-white/45 shadow-lg">
            <div>
                <h1 class="text-2xl">{{ $user->name }}</h1>
                <div class="text-xs opacity-75">{{ '@' . $user->username }} &middot; Joined {{ $user->created_at?->format('M Y') }}</div>
                <div class="text-sm mt-1.5">
                    <span class="font-bold">{{ number_format($user->followers_count) }}</span> <span class="opacity-75">{{ Str::plural('follower', $user->followers_count) }}</span>
                    <span class="opacity-50 mx-1">&middot;</span>
                    <span class="font-bold">{{ number_format($user->following_count) }}</span> <span class="opacity-75">following</span>
                </div>
                @if ($user->bio)
                    <p class="text-sm opacity-90 mt-2 max-w-xl">{{ $user->bio }}</p>
                @endif
            </div>
        </div>
        @if ($isOwnProfile)
            <div class="flex items-center gap-2">
                <a href="{{ route('stats.index') }}" class="glass-btn text-xs">Stats</a>
                <a href="{{ route('settings.edit') }}" class="glass-btn-primary text-xs">Edit Profile</a>
            </div>
        @elseauth
            <form method="POST" action="{{ $isFollowing ? route('users.unfollow', $user) : route('users.follow', $user) }}">
                @csrf
                @if ($isFollowing)
                    @method('DELETE')
                    <button type="submit" class="glass-btn text-xs">Unfollow</button>
                @else
                    <button type="submit" class="glass-btn-primary text-xs">Follow</button>
                @endif
            </form>
        @else
            <a href="{{ route('login') }}" class="glass-btn text-xs">Sign in to follow</a>
        @endif
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-7">
        <x-stat-card title="In Library" :value="number_format($totals->entries)" />
        <x-stat-card title="Completed" :value="number_format($totals->completed ?? 0)" accent />
        <x-stat-card title="Episodes" :value="number_format($totals->episodes)" />
        <x-stat-card title="Chapters" :value="number_format($totals->chapters)" />
        <x-stat-card title="Mean Score" :value="$totals->mean_score ? number_format($totals->mean_score, 2) : '–'" />
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-7">
            <section>
                <h2 class="text-lg font-bold mb-3">Favorites</h2>
                @if ($favorites->isEmpty())
                    <x-empty-state title="No favorites yet" :description="$isOwnProfile ? 'Star titles you love from your library or a title page.' : 'Nothing starred yet.'" />
                @else
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
                        @foreach ($favorites as $favorite)
                            @if ($favorite->title)
                                <x-poster-card :title="$favorite->title" />
                            @endif
                        @endforeach
                    </div>
                @endif
            </section>

            <section>
                <h2 class="text-lg font-bold mb-3">Recent Reviews</h2>
                <div class="space-y-3">
                    @forelse ($reviews as $review)
                        <a href="{{ route('catalog.show', [$review->title->slug, 'tab' => 'reviews']) }}" class="glass-card p-4 flex gap-4 hover:bg-white/10 transition">
                            <img loading="lazy" decoding="async" src="{{ $review->title->cover_url }}" alt="" class="w-12 h-16 object-cover rounded-lg shrink-0">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-bold">{{ $review->heading }}</span>
                                    @if ($review->rating)
                                        <span class="glass-badge badge-completed !text-xs">★ {{ $review->rating }}/10</span>
                                    @endif
                                    @if ($review->contains_spoilers)
                                        <span class="glass-badge badge-dropped !text-xs">Spoilers</span>
                                    @endif
                                </div>
                                <div class="text-xs opacity-75 mt-0.5">{{ $review->title->title }} &middot; {{ $review->entry_date?->format('M j, Y') }}</div>
                                @unless ($review->contains_spoilers)
                                    <p class="text-sm opacity-90 mt-1.5 line-clamp-2">{{ $review->body }}</p>
                                @endunless
                            </div>
                        </a>
                    @empty
                        <p class="text-sm opacity-75">No public reviews yet.</p>
                    @endforelse
                </div>
            </section>
        </div>

        <div class="space-y-6">
            <div class="glass-card p-5">
                <h2 class="text-base font-bold mb-3">Following</h2>
                @forelse ($following as $followed)
                    <a href="{{ route('users.show', $followed) }}" class="flex items-center gap-3 py-1.5 hover:underline">
                        <img loading="lazy" decoding="async" src="{{ $followed->avatar_url }}" alt="" class="w-8 h-8 rounded-full object-cover shrink-0">
                        <span class="min-w-0 text-sm">
                            <span class="block font-semibold truncate">{{ $followed->name }}</span>
                            <span class="block text-xs opacity-75 truncate">{{ '@' . $followed->username }}</span>
                        </span>
                    </a>
                @empty
                    <p class="text-xs opacity-75">Not following anyone yet.</p>
                @endforelse
            </div>

            <div class="glass-card p-5">
                <h2 class="text-base font-bold mb-3">Public Collections</h2>
                <div class="space-y-2">
                    @forelse ($collections as $collection)
                        <a href="{{ route('collections.public', $collection) }}" class="block p-3 rounded-xl bg-white/10 hover:bg-white/20 transition text-xs">
                            <div class="font-bold">{{ $collection->name }}</div>
                            <div class="opacity-75 mt-0.5">{{ $collection->titles_count }} {{ Str::plural('title', $collection->titles_count) }}</div>
                        </a>
                    @empty
                        <p class="text-xs opacity-75">No public collections yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
