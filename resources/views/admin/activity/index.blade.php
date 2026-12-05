@extends('layouts.app')

@section('title', 'Admin Activity Log')

@section('content')
    <h1 class="text-2xl sm:text-3xl font-extrabold mb-4">Platform Activity Log</h1>
    @include('admin._nav')

    <form action="{{ route('admin.activity.index') }}" method="GET" class="glass-card p-4 mb-6 flex flex-wrap gap-3">
        <input type="search" aria-label="Action" name="action" value="{{ request('action') }}" placeholder="Filter action (e.g. completed, admin_)" class="glass-input w-56 text-sm">
        <input type="search" aria-label="Search" name="q" value="{{ request('q') }}" placeholder="Search description..." class="glass-input flex-1 min-w-[200px] text-sm">
        <button type="submit" class="glass-btn-primary text-xs">Search</button>
    </form>

    <div class="space-y-2">
        @foreach ($logs as $log)
            <div class="glass-card p-3.5 flex flex-wrap items-center justify-between gap-3 text-xs">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="glass-badge !text-[10px] shrink-0">{{ $log->action }}</span>
                    <span class="font-semibold shrink-0">{{ $log->user ? '@' . $log->user->username : 'System' }}</span>
                    <span class="opacity-85 truncate">{{ $log->description }}</span>
                </div>
                <span class="opacity-70 shrink-0">{{ $log->created_at?->format('M j, Y H:i') }}</span>
            </div>
        @endforeach
    </div>

    <div class="mt-6">{{ $logs->links() }}</div>
@endsection
