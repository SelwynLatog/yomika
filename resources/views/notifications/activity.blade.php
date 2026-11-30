@extends('layouts.app')

@section('title', 'Activity History')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold">Activity History</h1>
            <p class="text-xs sm:text-sm opacity-75 mt-0.5">Your recent library, progress, collection, and account actions.</p>
        </div>
        <a href="{{ route('notifications.index') }}" class="glass-btn text-xs">Notifications</a>
    </div>

    @if ($logs->isEmpty())
        <x-empty-state title="No activity logged yet" description="Actions you perform across YOMIKA will appear chronologically here." />
    @else
        <div class="space-y-2.5">
            @foreach ($logs as $log)
                <div class="glass-card p-3.5 flex items-center justify-between gap-4 text-xs sm:text-sm">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="glass-badge !text-[10px] shrink-0">{{ str_replace('_', ' ', $log->action) }}</span>
                        <span class="truncate">{{ $log->description }}</span>
                    </div>
                    <span class="text-xs opacity-70 shrink-0">{{ $log->created_at?->format('M j, Y H:i') }}</span>
                </div>
            @endforeach
        </div>
        <div class="mt-6">{{ $logs->links() }}</div>
    @endif
@endsection
