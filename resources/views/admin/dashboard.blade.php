@extends('layouts.app')

@section('title', 'Admin Dashboard')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4 mb-4">
        <div>
            <span class="glass-badge badge-watching mb-1.5">Administration</span>
            <h1 class="text-2xl sm:text-3xl">Admin Control Center</h1>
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

    <div class="grid lg:grid-cols-3 gap-4 mb-7">
        <div class="glass-card p-5 lg:col-span-2">
            <h2 class="text-base font-bold mb-3">Community, Last 12 Months</h2>
            <div class="h-64">
                <canvas id="communityTrendChart" role="img" aria-label="New members, progress updates and reviews per month"></canvas>
            </div>
        </div>
        <div class="glass-card p-5">
            <h2 class="text-base font-bold mb-3">Most Tracked Titles</h2>
            <ol class="space-y-2.5">
                @forelse ($stats['most_tracked'] as $title)
                    <li>
                        <a href="{{ route('catalog.show', $title->slug) }}" class="flex items-center gap-3 hover:underline">
                            <img loading="lazy" decoding="async" src="{{ $title->cover_url }}" alt="" class="w-9 h-12 object-cover rounded-lg shrink-0">
                            <span class="min-w-0 flex-1">
                                <span class="block font-semibold text-sm truncate">{{ $title->title }}</span>
                                <span class="block text-xs opacity-75">{{ $title->library_entries_count }} {{ Str::plural('member', $title->library_entries_count) }}@if ($title->library_entries_avg_rating), avg {{ number_format($title->library_entries_avg_rating, 1) }}@endif</span>
                            </span>
                        </a>
                    </li>
                @empty
                    <li class="text-sm opacity-75">Nothing tracked yet.</li>
                @endforelse
            </ol>
        </div>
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
                        <span class="glass-badge !text-xs">{{ $log->action }}</span>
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

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js" integrity="sha384-JUh163oCRItcbPme8pYnROHQMC6fNKTBWtRG3I3I0erJkzNgL7uxKlNwcrcFKeqF" crossorigin="anonymous"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const trend = @json($stats['community_trend']);
        const canvas = document.getElementById('communityTrendChart');
        if (!canvas || !window.Chart) return;

        const theme = window.yomikaChartTheme();
        const ticks = { color: theme.textDim, precision: 0 };
        new Chart(canvas, {
            type: 'bar',
            data: {
                labels: trend.map(m => m.label),
                datasets: [
                    { label: 'New members', data: trend.map(m => m.new_members), backgroundColor: theme.status.plan_to_watch, borderRadius: 8, yAxisID: 'y' },
                    { label: 'Reviews', data: trend.map(m => m.reviews), backgroundColor: theme.status.reading, borderRadius: 8, yAxisID: 'y' },
                    { label: 'Progress updates', data: trend.map(m => m.progress_updates), type: 'line', borderColor: theme.status.completed, backgroundColor: theme.status.completed, tension: 0.35, yAxisID: 'updates' }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { labels: { color: theme.text } } },
                scales: {
                    x: { ticks: { color: theme.textDim }, grid: { color: theme.grid } },
                    y: { beginAtZero: true, ticks, grid: { color: theme.grid }, title: { display: true, text: 'Members and reviews', color: theme.textDim } },
                    updates: { position: 'right', beginAtZero: true, ticks, grid: { display: false }, title: { display: true, text: 'Progress updates', color: theme.textDim } }
                }
            }
        });
    });
</script>
@endpush
