@props([
    'title',
    'entry' => null,
    'showQuickAdd' => true,
])

@php
    if ($entry && ! $entry->relationLoaded('title')) {
        $entry->setRelation('title', $title);
    }
    $metric = $entry ? $entry->activeMetric() : null;
    $progressVal = $entry && $metric ? $entry->currentProgressValue($metric) : 0;
    $progressTotal = $entry && $metric ? $entry->totalProgressTarget($metric) : null;
    $progressPct = $entry && $metric ? $entry->progressPercent($metric) : 0;
@endphp

<div class="group flex flex-col">
    <div class="poster-card">
        <a href="{{ route('catalog.show', $title->slug) }}" class="block w-full h-full">
            <img src="{{ $title->cover_url }}" alt="{{ $title->title }}" loading="lazy" decoding="async">
        </a>

        {{-- Top Badges (no backdrop-filter for grid smoothness) --}}
        <div class="absolute top-2.5 left-2.5 right-2.5 flex items-start justify-between gap-1 pointer-events-none">
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide bg-black/45 text-white border border-white/25">
                {{ $title->format ?? $title->media_type->label() }}
            </span>

            @if ($entry && $entry->rating)
                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-black/55 text-[#22e564] border border-white/25">
                    ★ {{ $entry->rating }}
                </span>
            @elseif (isset($title->library_entries_avg_rating) && $title->library_entries_avg_rating)
                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-black/55 text-amber-300 border border-white/25">
                    ★ {{ number_format((float) $title->library_entries_avg_rating, 1) }}
                </span>
            @endif
        </div>

        @if ($entry && $entry->is_favorite)
            <span class="absolute top-10 right-2.5 text-rose-400 drop-shadow-sm pointer-events-none text-sm" title="Favorite">♥</span>
        @endif

        {{-- Hover Strip (ONLY this small strip blurs) --}}
        <div class="poster-hover-strip">
            <a href="{{ route('catalog.show', $title->slug) }}" class="poster-strip-title block text-xs font-bold leading-snug line-clamp-2 hover:underline">
                {{ $title->title }}
            </a>

            @if ($entry)
                <div class="mt-1.5 flex items-center justify-between gap-1.5 text-[11px] opacity-90">
                    <x-status-badge :status="$entry->status" class="!text-[10px] !py-0.5 !px-2" />
                    <span class="font-semibold">
                        {{ $metric->singularLabel() }} {{ $progressVal }}/{{ $progressTotal ?? '?' }}
                    </span>
                </div>
                <div class="glass-progress !h-1.5 mt-1.5">
                    <div class="glass-progress-fill" style="width: {{ $progressPct }}%"></div>
                </div>
            @elseif ($showQuickAdd && auth()->check())
                <button type="button"
                        @click.prevent="$dispatch('open-quick-add', { titleId: {{ $title->id }}, titleName: @js($title->title), mediaType: '{{ $title->media_type->value }}' })"
                        class="mt-2 w-full glass-btn-primary !py-1.5 !text-[11px]">
                    + Add to Library
                </button>
            @elseif (! auth()->check())
                <a href="{{ route('catalog.show', $title->slug) }}" class="mt-2 block text-center glass-btn !py-1 !text-[11px]">
                    View Details
                </a>
            @endif
        </div>
    </div>

    <a href="{{ route('catalog.show', $title->slug) }}" class="mt-2 text-xs sm:text-sm font-semibold leading-tight line-clamp-2 hover:underline px-0.5">
        {{ $title->title }}
    </a>
    <div class="text-[11px] opacity-75 px-0.5 mt-0.5 flex items-center justify-between gap-2">
        <span>{{ $title->release_year ?? 'TBA' }}</span>
        @if ($entry)
            <span class="truncate">{{ $entry->status->label() }}</span>
        @elseif ($title->episodes_total)
            <span>{{ $title->episodes_total }} eps</span>
        @elseif ($title->chapters_total)
            <span>{{ $title->chapters_total }} ch</span>
        @endif
    </div>
</div>
