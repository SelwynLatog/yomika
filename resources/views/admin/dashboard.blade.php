@extends('layouts.app')

@section('title', 'Admin Dashboard')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4 mb-4">
        <div>
            <span class="glass-badge badge-watching mb-1.5">Administration</span>
            <h1 class="text-2xl sm:text-3xl font-extrabold">Admin Control Center</h1>
        </div>
        <a href="{{ route('admin.titles.create') }}" class="glass-btn-primary text-xs">+ Add Catalog Title</a>
    </div>

    @include('admin._nav')

    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4 mb-7">
        <x-stat-card title="Total Users" :value="$stats['users_total']" :subtitle="$stats['users_suspended'] . ' suspended'" />
        <x-stat-card title="Catalog Titles" :value="$stats['titles_total']" :subtitle="$stats['anime_total'] . ' anime · ' . $stats['manga_total'] . ' manga'" accent />
        <x-stat-card title="Library Entries" :value="number_format($stats['library_entries_total'])" />
        <x-stat-card title="Collections & Journal" :value="$stats['collections_total'] . ' / ' . $stats['journal_entries_total']" />
        <x-stat-card title="Open Reports" :value="$stats['open_reports_count']" :subtitle="$stats['open_reports_count'] > 0 ? 'Needs review' : 'Queue clear'" />
    </div>

    <div class="glass-card p-5">
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-base font-bold">Recent Platform Activity</h2>
            <a href="{{ route('admin.activity.index') }}" class="text-xs underline opacity-80">View full log</a>
        </div>
        <div class="space-y-2 text-xs">
            @forelse ($stats['recent_activity'] as $log)
                <div class="flex flex-wrap items-center justify-between gap-2 py-2 border-b border-white/10">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="glass-badge !text-[10px]">{{ $log->action }}</span>
                        <span class="font-semibold">{{ $log->user ? '@' . $log->user->username : 'System' }}</span>
                        <span class="opacity-85 truncate">{{ $log->description }}</span>
                    </div>
                    <span class="opacity-70 shrink-0">{{ $log->created_at?->diffForHumans() }}</span>
                </div>
            @empty
                <p class="opacity-75">No activity recorded yet.</p>
            @endforelse
        </div>
    </div>
@endsection
