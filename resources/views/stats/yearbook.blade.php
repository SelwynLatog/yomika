@extends('layouts.app')

@section('title', 'Yearbook ' . $recap['year'])

@section('content')
    <x-section-nav section="stats" />

    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <span class="glass-badge badge-watching mb-2">Annual Story Recap</span>
            <h1 class="text-3xl sm:text-4xl font-black tracking-tight">{{ $recap['year'] }} in Stories</h1>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @foreach ($recap['available_years'] as $yr)
                <a href="{{ route('yearbook.show', $yr) }}"
                   class="glass-btn !py-1.5 !px-3.5 text-xs {{ (int) $yr === (int) $recap['year'] ? '!bg-white/35 font-extrabold' : '' }}">
                    {{ $yr }}
                </a>
            @endforeach
        </div>
    </div>

    @if (! $recap['has_data'])
        <x-empty-state title="No recorded story activity in {{ $recap['year'] }}" description="Try switching to another year above or start logging progress today." actionLabel="Back to Stats" :actionHref="route('stats.index')" />
    @else
        {{-- Big Hero Numbers --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-7">
            <x-stat-card title="Completed in {{ $recap['year'] }}" :value="$recap['total_completed']" :subtitle="$recap['anime_completed'] . ' anime · ' . $recap['manga_completed'] . ' manga'" accent />
            <x-stat-card title="Episodes Logged" :value="number_format($recap['episodes_logged'])" />
            <x-stat-card title="Chapters Read" :value="number_format($recap['chapters_logged'])" />
            <x-stat-card title="Average Score" :value="$recap['average_score'] !== null ? $recap['average_score'] . ' / 10' : '—'" :subtitle="$recap['reviews_count'] . ' reviews written'" />
        </div>

        {{-- Top 5 Posters --}}
        @if ($recap['top_posters']->isNotEmpty())
            <div class="glass-card p-6 mb-7">
                <h2 class="text-lg font-extrabold mb-4">Top 5 Highlights of {{ $recap['year'] }}</h2>
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-4">
                    @foreach ($recap['top_posters'] as $index => $entry)
                        <div class="relative">
                            <span class="absolute -top-2 -left-2 z-20 w-7 h-7 rounded-full bg-[#22e564] text-[#05230f] font-black text-xs flex items-center justify-center shadow-sm">
                                #{{ $index + 1 }}
                            </span>
                            <x-poster-card :title="$entry->title" :entry="$entry" :showQuickAdd="false" />
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Story Highlights + Monthly / Rating Charts --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-7">
            <div class="glass-card p-5 space-y-4">
                <h2 class="text-base font-bold">Yearbook Highlights</h2>

                <div class="p-4 rounded-2xl bg-white/10">
                    <div class="text-xs uppercase tracking-wider opacity-70">Busiest Month</div>
                    @if ($recap['busiest_month'])
                        <div class="text-xl font-extrabold mt-1">{{ $recap['busiest_month']['full_month'] }}</div>
                        <div class="text-xs opacity-75 mt-0.5">{{ $recap['busiest_month']['completions'] }} completed &middot; {{ $recap['busiest_month']['logs'] }} progress updates</div>
                    @else
                        <div class="text-sm opacity-75 mt-1">Steady pacing all year</div>
                    @endif
                </div>

                <div class="p-4 rounded-2xl bg-white/10">
                    <div class="text-xs uppercase tracking-wider opacity-70">Top Genres</div>
                    @if (! empty($recap['top_genres']))
                        <div class="flex flex-wrap gap-1.5 mt-2">
                            @foreach ($recap['top_genres'] as $tg)
                                <span class="glass-badge">{{ $tg['name'] }} ({{ $tg['count'] }})</span>
                            @endforeach
                        </div>
                    @else
                        <p class="text-xs opacity-75 mt-1">Run MAL sync to populate genres.</p>
                    @endif
                </div>

                @if ($recap['lowest_rated'] && $recap['lowest_rated']->title)
                    <div class="p-4 rounded-2xl bg-rose-500/15 border border-rose-300/30">
                        <div class="text-xs uppercase tracking-wider opacity-80">Lowest Rated ("Never Again")</div>
                        <div class="flex items-center gap-3 mt-2">
                            <img src="{{ $recap['lowest_rated']->title->cover_url }}" alt="{{ $recap['lowest_rated']->title->title }}" class="w-10 h-14 object-cover rounded-lg border border-white/25">
                            <div class="min-w-0">
                                <a href="{{ route('catalog.show', $recap['lowest_rated']->title->slug) }}" class="font-bold text-sm hover:underline line-clamp-1">{{ $recap['lowest_rated']->title->title }}</a>
                                <div class="text-xs text-rose-200 font-bold">Score: {{ $recap['lowest_rated']->rating }}/10</div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <div class="glass-card p-5">
                <h2 class="text-base font-bold mb-3">Monthly Completions</h2>
                <div class="h-64">
                    <canvas id="yearbookMonthlyChart"></canvas>
                </div>
            </div>

            <div class="glass-card p-5">
                <h2 class="text-base font-bold mb-3">Rating Distribution</h2>
                <div class="h-64">
                    <canvas id="yearbookRatingChart"></canvas>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
@if ($recap['has_data'])
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const months = @json($recap['monthly_series']);
        const ratings = @json($recap['rating_distribution']);

        const mCtx = document.getElementById('yearbookMonthlyChart');
        if (mCtx && window.Chart) {
            new Chart(mCtx, {
                type: 'line',
                data: {
                    labels: months.map(m => m.month),
                    datasets: [{
                        label: 'Completions',
                        data: months.map(m => m.completions),
                        borderColor: '#22e564',
                        backgroundColor: 'rgba(34, 229, 100, 0.22)',
                        fill: true,
                        tension: 0.35
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { ticks: { color: '#ffffff' }, grid: { color: 'rgba(255,255,255,0.08)' } },
                        y: { beginAtZero: true, ticks: { color: '#ffffff', precision: 0 }, grid: { color: 'rgba(255,255,255,0.08)' } }
                    }
                }
            });
        }

        const rCtx = document.getElementById('yearbookRatingChart');
        if (rCtx && window.Chart) {
            new Chart(rCtx, {
                type: 'bar',
                data: {
                    labels: Object.keys(ratings).map(k => k + '★'),
                    datasets: [{
                        label: 'Titles',
                        data: Object.values(ratings),
                        backgroundColor: 'rgba(167, 139, 250, 0.72)',
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { ticks: { color: '#ffffff' }, grid: { color: 'rgba(255,255,255,0.08)' } },
                        y: { beginAtZero: true, ticks: { color: '#ffffff', precision: 0 }, grid: { color: 'rgba(255,255,255,0.08)' } }
                    }
                }
            });
        }
    });
</script>
@endif
@endpush
