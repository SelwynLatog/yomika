@extends('layouts.app')

@section('title', 'Stats')

@section('content')
    <x-section-nav section="stats" />

    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl sm:text-3xl">Stats</h1>
            <p class="text-xs sm:text-sm opacity-75 mt-0.5">Your viewing &amp; reading overview, genre tastes, and monthly activity.</p>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4 mb-7">
        <x-stat-card title="Anime Completed" :value="$stats['anime_completed']" accent />
        <x-stat-card title="Manga Completed" :value="$stats['manga_completed']" />
        <x-stat-card title="Episodes Watched" :value="number_format($stats['episodes_watched'])" />
        <x-stat-card title="Chapters Read" :value="number_format($stats['chapters_read'])" />
        <x-stat-card title="Mean Score" :value="$stats['average_rating'] !== null ? $stats['average_rating'] : '—'" />
        <x-stat-card title="Physical Volumes" :value="$stats['physical_volumes_owned']" :subtitle="'$' . number_format($stats['physical_spend'], 2) . ' spent'" />
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-7">
        <div class="glass-card p-5 lg:col-span-2">
            <h2 class="text-base font-bold mb-3">12-Month Activity</h2>
            <div class="h-64">
                <canvas id="monthlyActivityChart"></canvas>
            </div>
        </div>

        <div class="glass-card p-5">
            <h2 class="text-base font-bold mb-3">Status Breakdown</h2>
            <div class="h-52">
                <canvas id="statusBreakdownChart"></canvas>
            </div>
            <div class="grid grid-cols-2 gap-1.5 mt-3 text-xs">
                @foreach ($stats['status_breakdown'] as $item)
                    <div class="flex items-center justify-between px-2 py-1 rounded-lg bg-white/10">
                        <span class="opacity-80">{{ $item['label'] }}</span>
                        <span class="font-bold">{{ $item['count'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-7">
        <div class="glass-card p-5">
            <h2 class="text-base font-bold mb-3">Favorite Genres</h2>
            @if (empty($stats['favorite_genres']))
                <p class="text-xs opacity-75">Genres populate once titles are tagged or synced.</p>
            @else
                <div class="space-y-2.5">
                    @foreach ($stats['favorite_genres'] as $genre)
                        <div class="flex items-center justify-between text-xs p-2.5 rounded-xl bg-white/10">
                            <a href="{{ route('genres.show', $genre['slug']) }}" class="font-bold hover:underline">{{ $genre['name'] }}</a>
                            <div class="flex items-center gap-3">
                                <span>{{ $genre['count'] }} titles</span>
                                @if ($genre['avg_rating'])
                                    <span class="text-accent-text font-bold">★ {{ $genre['avg_rating'] }}</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="glass-card p-5">
            <h2 class="text-base font-bold mb-3">Highest Rated</h2>
            <div class="space-y-2.5">
                @forelse ($stats['highest_rated'] as $entry)
                    <a href="{{ route('catalog.show', $entry->title->slug) }}" class="flex items-center justify-between gap-3 p-2 rounded-xl bg-white/10 hover:bg-white/20 transition text-xs">
                        <div class="flex items-center gap-3 min-w-0">
                            <img loading="lazy" decoding="async" src="{{ $entry->title->cover_url }}" alt="{{ $entry->title->title }}" class="w-9 h-12 object-cover rounded-lg border border-white/25 shrink-0">
                            <span class="font-bold truncate">{{ $entry->title->title }}</span>
                        </div>
                        <span class="glass-badge badge-completed shrink-0">★ {{ $entry->rating }}/10</span>
                    </a>
                @empty
                    <p class="text-xs opacity-75">Rate entries in your library to see top picks here.</p>
                @endforelse
            </div>
        </div>
    </div>

    @if ($stats['recent_completions']->isNotEmpty())
        <div class="glass-card p-5">
            <h2 class="text-base font-bold mb-3">Recent Completion History</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach ($stats['recent_completions'] as $entry)
                    <a href="{{ route('catalog.show', $entry->title->slug) }}" class="p-3 rounded-xl bg-white/10 hover:bg-white/20 transition flex items-center gap-3 text-xs">
                        <img loading="lazy" decoding="async" src="{{ $entry->title->cover_url }}" alt="{{ $entry->title->title }}" class="w-10 h-14 object-cover rounded-lg border border-white/25 shrink-0">
                        <div class="min-w-0 flex-1">
                            <div class="font-bold truncate">{{ $entry->title->title }}</div>
                            <div class="opacity-75 mt-0.5">{{ $entry->completed_on?->format('M j, Y') }}</div>
                        </div>
                        @if ($entry->rating)
                            <span class="font-bold text-accent-text">★ {{ $entry->rating }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    @endif
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js" integrity="sha384-JUh163oCRItcbPme8pYnROHQMC6fNKTBWtRG3I3I0erJkzNgL7uxKlNwcrcFKeqF" crossorigin="anonymous"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const monthly = @json($stats['monthly_activity']);
        const breakdown = @json($stats['status_breakdown']);
        const theme = window.yomikaChartTheme();
        const ticks = { color: theme.textDim, precision: 0 };

        const ctx1 = document.getElementById('monthlyActivityChart');
        if (ctx1 && window.Chart) {
            new Chart(ctx1, {
                type: 'bar',
                data: {
                    labels: monthly.map(m => m.label),
                    datasets: [
                        { label: 'Completions', data: monthly.map(m => m.completions), backgroundColor: theme.status.completed, borderRadius: 8, yAxisID: 'y' },
                        { label: 'Progress Logs', data: monthly.map(m => m.logs), type: 'line', borderColor: theme.status.watching, backgroundColor: theme.status.watching, tension: 0.35, yAxisID: 'logs' }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { labels: { color: theme.text } } },
                    scales: {
                        x: { ticks: { color: theme.textDim }, grid: { color: theme.grid } },
                        y: { beginAtZero: true, ticks, grid: { color: theme.grid }, title: { display: true, text: 'Completions', color: theme.textDim } },
                        logs: { position: 'right', beginAtZero: true, ticks, grid: { display: false }, title: { display: true, text: 'Logs', color: theme.textDim } }
                    }
                }
            });
        }

        const ctx2 = document.getElementById('statusBreakdownChart');
        if (ctx2 && window.Chart) {
            const statuses = Object.keys(breakdown);
            new Chart(ctx2, {
                type: 'doughnut',
                data: {
                    labels: statuses.map(s => breakdown[s].label),
                    datasets: [{
                        data: statuses.map(s => breakdown[s].count),
                        backgroundColor: statuses.map(s => theme.status[s]),
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } }
                }
            });
        }
    });
</script>
@endpush
