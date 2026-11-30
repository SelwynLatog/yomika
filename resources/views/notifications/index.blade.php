@extends('layouts.app')

@section('title', 'Notifications')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold">Notifications</h1>
            <p class="text-xs sm:text-sm opacity-75 mt-0.5">Completion alerts, report updates, and system announcements.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('activity.index') }}" class="glass-btn text-xs">Personal Activity</a>
            <form action="{{ route('notifications.readAll') }}" method="POST">
                @csrf
                <button type="submit" class="glass-btn-primary text-xs">Mark All Read</button>
            </form>
        </div>
    </div>

    @if ($notifications->isEmpty())
        <x-empty-state title="No notifications yet" description="When you complete titles or receive updates, they'll appear here." />
    @else
        <div class="space-y-3">
            @foreach ($notifications as $notification)
                <div class="glass-card p-4 flex flex-wrap items-center justify-between gap-4 {{ $notification->read_at ? 'opacity-75' : 'border-white/45' }}">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            @if (! $notification->read_at)
                                <span class="w-2.5 h-2.5 rounded-full bg-[#22e564] shrink-0"></span>
                            @endif
                            <h2 class="font-bold text-sm">{{ $notification->data['title'] ?? 'Notification' }}</h2>
                            <span class="glass-badge !text-[10px]">{{ ucfirst($notification->data['category'] ?? 'general') }}</span>
                        </div>
                        <p class="text-xs sm:text-sm opacity-85 mt-1">{{ $notification->data['message'] ?? '' }}</p>
                        <div class="text-[11px] opacity-65 mt-1">{{ $notification->created_at?->diffForHumans() }}</div>
                    </div>
                    <div class="flex items-center gap-2">
                        @if (! empty($notification->data['action_url']))
                            <a href="{{ $notification->data['action_url'] }}" class="glass-btn text-xs">Open</a>
                        @endif
                        @if (! $notification->read_at)
                            <form action="{{ route('notifications.read', $notification->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="glass-btn text-xs">Mark Read</button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-6">{{ $notifications->links() }}</div>
    @endif
@endsection
