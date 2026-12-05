@extends('layouts.app')

@section('title', 'My Library')

@section('content')
    <x-section-nav section="library" />

    <div x-data="{
        viewMode: localStorage.getItem('yomika_library_view') || 'grid',
        setView(mode) {
            this.viewMode = mode;
            try { localStorage.setItem('yomika_library_view', mode); } catch (e) {}
        }
    }">
        <div class="flex flex-wrap items-center justify-between gap-4 mb-5">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold">My Library</h1>
                <p class="text-xs sm:text-sm opacity-75 mt-0.5">{{ $totalCount }} cataloged stories in your collection.</p>
            </div>
            <div class="flex items-center gap-2">
                <div class="glass-pill p-1 flex items-center gap-1">
                    <button type="button" @click="setView('grid')" :class="viewMode === 'grid' && 'bg-white/25'" class="px-3 py-1 rounded-full text-xs font-semibold transition">Grid</button>
                    <button type="button" @click="setView('list')" :class="viewMode === 'list' && 'bg-white/25'" class="px-3 py-1 rounded-full text-xs font-semibold transition">List</button>
                </div>
            </div>
        </div>

        {{-- Status Tabs with Counts --}}
        @php
            $tabs = [
                ['key' => 'all', 'label' => 'All', 'count' => $totalCount, 'href' => route('library.index', array_merge(request()->except('page', 'status'), ['status' => 'all']))],
            ];
            foreach (\App\Enums\LibraryStatus::cases() as $st) {
                $tabs[] = [
                    'key' => $st->value,
                    'label' => $st->label(),
                    'count' => $statusCounts[$st->value] ?? 0,
                    'href' => route('library.index', array_merge(request()->except('page', 'status'), ['status' => $st->value])),
                ];
            }
        @endphp
        <x-tabs :tabs="$tabs" :active="$activeStatus" class="mb-5" />

        {{-- Filters --}}
        <form action="{{ route('library.index') }}" method="GET" data-auto-submit class="glass-card p-4 mb-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
            <input type="hidden" name="status" value="{{ $activeStatus }}">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Filter by title..." aria-label="Filter by title" class="glass-input text-sm lg:col-span-3">

            <select name="media_type" aria-label="Media type" class="glass-input text-sm lg:col-span-2">
                <option value="">All Media</option>
                @foreach (\App\Enums\MediaType::cases() as $mt)
                    <option value="{{ $mt->value }}" @selected(request('media_type') === $mt->value)>{{ $mt->label() }}</option>
                @endforeach
            </select>

            <select name="tag" aria-label="Tag" class="glass-input text-sm lg:col-span-2">
                <option value="">All Tags</option>
                @foreach ($tags as $tag)
                    <option value="{{ $tag->id }}" @selected((string) request('tag') === (string) $tag->id)>#{{ $tag->name }}</option>
                @endforeach
            </select>

            <select name="rating" aria-label="Rating" class="glass-input text-sm lg:col-span-2">
                <option value="">Any Rating</option>
                @for ($r = 10; $r >= 1; $r--)
                    <option value="{{ $r }}" @selected((string) request('rating') === (string) $r)>★ {{ $r }}</option>
                @endfor
            </select>

            <select name="sort" aria-label="Sort order" class="glass-input text-sm lg:col-span-3">
                <option value="updated" @selected($sort === 'updated')>Recently Updated</option>
                <option value="completed_desc" @selected($sort === 'completed_desc')>Completed Date</option>
                <option value="rating_desc" @selected($sort === 'rating_desc')>Highest Rated</option>
                <option value="title_asc" @selected($sort === 'title_asc')>A - Z</option>
            </select>

            <div class="flex flex-wrap items-center justify-end gap-2 sm:col-span-2 lg:col-span-12">
                <label class="glass-btn !py-1.5 text-xs mr-auto cursor-pointer">
                    <input type="checkbox" name="favorite" value="1" @checked(request()->boolean('favorite')) class="sr-only">
                    <span class="{{ request()->boolean('favorite') ? 'text-rose-400' : 'opacity-70' }}" aria-hidden="true">♥</span>
                    Favorites only
                </label>
                <button type="submit" class="glass-btn-primary !py-1.5 text-xs">Apply</button>
                <a href="{{ route('library.index', ['status' => $activeStatus]) }}" class="glass-btn !py-1.5 text-xs">Reset</a>
            </div>
        </form>

        @if ($entries->isEmpty())
            <x-empty-state title="No library entries match" description="Add titles from the catalog or clear your active filters." actionLabel="Browse Catalog" :actionHref="route('catalog.index')" />
        @else
            {{-- GRID VIEW --}}
            <div x-show="viewMode === 'grid'" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
                @foreach ($entries as $entry)
                    @if ($entry->title)
                        @php
                            $metric = $entry->activeMetric();
                            $val = $entry->currentProgressValue($metric);
                            $total = $entry->totalProgressTarget($metric);
                            $pct = $entry->progressPercent($metric);
                        @endphp
                        <div class="flex flex-col"
                             x-data="progressWidget({
                                 url: '{{ route('library.progress', $entry) }}',
                                 favUrl: '{{ route('library.favorite', $entry) }}',
                                 metric: '{{ $metric->value }}',
                                 unit: '{{ $metric->singularLabel() }}',
                                 value: {{ $val }},
                                 total: {{ $total !== null ? $total : 'null' }},
                                 percent: {{ $pct }},
                                 statusLabel: @js($entry->status->label()),
                                 statusColor: '{{ $entry->status->colorClass() }}',
                                 isFavorite: {{ $entry->is_favorite ? 'true' : 'false' }}
                             })">
                            <div class="poster-card">
                                <a href="{{ route('catalog.show', $entry->title->slug) }}" class="block w-full h-full">
                                    <img src="{{ $entry->title->cover_url }}" alt="{{ $entry->title->title }}" loading="lazy">
                                </a>

                                <div class="absolute top-2.5 left-2.5 right-2.5 flex items-start justify-between gap-1 pointer-events-none">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-black/50 text-white border border-white/25">
                                        {{ $entry->title->format ?? $entry->title->media_type->label() }}
                                    </span>
                                    @if ($entry->rating)
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-black/55 text-[#22e564] border border-white/25">
                                            ★ {{ $entry->rating }}
                                        </span>
                                    @endif
                                </div>

                                <button type="button" @click.prevent="toggleFav()"
                                        class="absolute top-10 right-2.5 w-7 h-7 rounded-full bg-black/45 flex items-center justify-center text-xs transition hover:scale-110"
                                        :class="isFavorite ? 'text-rose-400' : 'text-white/75'"
                                        title="Toggle favorite">♥</button>

                                <div class="poster-hover-strip">
                                    <a href="{{ route('catalog.show', $entry->title->slug) }}" class="poster-strip-title block text-xs font-bold line-clamp-2 hover:underline">
                                        {{ $entry->title->title }}
                                    </a>
                                    <div class="flex items-center justify-between text-[11px] mt-1.5">
                                        <span class="glass-badge !text-[10px] !py-0.5 !px-2" :class="statusColor" x-text="statusLabel"></span>
                                        <span class="font-semibold"><span x-text="value"></span>/<span x-text="total ?? '?'"></span></span>
                                    </div>
                                    <div class="glass-progress !h-1.5 mt-1.5">
                                        <div class="glass-progress-fill" :style="'width:' + percent + '%'"></div>
                                    </div>
                                    <div class="flex items-center gap-1.5 mt-2">
                                        <button type="button" @click.prevent="step(-1)" :disabled="busy || value <= 0" class="glass-btn !px-2.5 !py-1 !text-xs disabled:opacity-40">-1</button>
                                        <button type="button" @click.prevent="step(1)" :disabled="busy || (total !== null && value >= total)" class="glass-btn-primary flex-1 !py-1 !text-xs disabled:opacity-40">+1 <span x-text="unit"></span></button>
                                    </div>
                                </div>
                            </div>

                            <a href="{{ route('catalog.show', $entry->title->slug) }}" class="mt-2 text-xs sm:text-sm font-semibold line-clamp-2 hover:underline px-0.5">
                                {{ $entry->title->title }}
                            </a>
                            <div class="text-[11px] opacity-75 px-0.5 flex items-center justify-between gap-1 mt-0.5">
                                <span x-text="statusLabel"></span>
                                <span><span x-text="unit"></span> <span x-text="value"></span>/<span x-text="total ?? '?'"></span></span>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>

            {{-- LIST VIEW --}}
            <div x-show="viewMode === 'list'" x-cloak class="space-y-2.5">
                @foreach ($entries as $entry)
                    @if ($entry->title)
                        @php
                            $metric = $entry->activeMetric();
                            $val = $entry->currentProgressValue($metric);
                            $total = $entry->totalProgressTarget($metric);
                            $pct = $entry->progressPercent($metric);
                        @endphp
                        <div class="glass-card p-3 sm:p-4 flex flex-wrap sm:flex-nowrap items-center gap-4"
                             x-data="progressWidget({
                                 url: '{{ route('library.progress', $entry) }}',
                                 favUrl: '{{ route('library.favorite', $entry) }}',
                                 metric: '{{ $metric->value }}',
                                 unit: '{{ $metric->singularLabel() }}',
                                 value: {{ $val }},
                                 total: {{ $total !== null ? $total : 'null' }},
                                 percent: {{ $pct }},
                                 statusLabel: @js($entry->status->label()),
                                 statusColor: '{{ $entry->status->colorClass() }}',
                                 isFavorite: {{ $entry->is_favorite ? 'true' : 'false' }}
                             })">
                            <a href="{{ route('catalog.show', $entry->title->slug) }}" class="shrink-0">
                                <img src="{{ $entry->title->cover_url }}" alt="{{ $entry->title->title }}" class="w-14 h-20 object-cover rounded-xl border border-white/25 shadow-sm">
                            </a>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('catalog.show', $entry->title->slug) }}" class="font-bold text-sm sm:text-base hover:underline truncate">
                                        {{ $entry->title->title }}
                                    </a>
                                    <span class="glass-badge !text-[11px]" :class="statusColor" x-text="statusLabel"></span>
                                    @if ($entry->rating)
                                        <span class="text-xs font-bold text-[#22e564]">★ {{ $entry->rating }}/10</span>
                                    @endif
                                </div>
                                <div class="flex flex-wrap items-center gap-2 mt-1 text-xs opacity-75">
                                    <span>{{ $entry->title->format ?? $entry->title->media_type->label() }}</span>
                                    @foreach ($entry->tags as $tag)
                                        <span class="px-2 py-0.5 rounded-full bg-white/10">#{{ $tag->name }}</span>
                                    @endforeach
                                </div>
                                <div class="mt-2 max-w-md flex items-center gap-3">
                                    <div class="glass-progress flex-1">
                                        <div class="glass-progress-fill" :style="'width:' + percent + '%'"></div>
                                    </div>
                                    <span class="text-xs font-semibold shrink-0"><span x-text="percent"></span>%</span>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0 ml-auto">
                                <button type="button" @click="toggleFav()" class="glass-btn !h-8 !w-8 !p-0 text-sm" :class="isFavorite ? 'text-rose-400' : 'opacity-70'" :aria-pressed="isFavorite" aria-label="Toggle favorite">♥</button>
                                <button type="button" @click="step(-1)" :disabled="busy || value <= 0" class="glass-btn !h-8 !min-w-8 !px-2.5 !py-0 text-xs disabled:opacity-40">-1</button>
                                <input type="number" x-model.number="inputVal" @keydown.enter.prevent="setVal(inputVal)" @change="setVal(inputVal)"
                                       min="0" :max="total ?? 99999" aria-label="Current progress"
                                       class="glass-input !h-8 !w-14 !py-0 !px-2 text-center text-xs font-bold">
                                <span class="text-xs opacity-75">/ <span x-text="total ?? '?'"></span></span>
                                <button type="button" @click="step(1)" :disabled="busy || (total !== null && value >= total)" class="glass-btn-primary !h-8 !px-3.5 !py-0 text-xs disabled:opacity-40">+1</button>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>

            <div class="mt-8">{{ $entries->links() }}</div>
        @endif
    </div>
@endsection

@push('scripts')
<script>
    function progressWidget(initial) {
        return {
            url: initial.url,
            favUrl: initial.favUrl,
            metric: initial.metric,
            unit: initial.unit,
            value: initial.value,
            inputVal: initial.value,
            total: initial.total,
            percent: initial.percent,
            statusLabel: initial.statusLabel,
            statusColor: initial.statusColor,
            isFavorite: initial.isFavorite,
            busy: false,
            async step(delta) {
                return this.setVal(this.value + delta);
            },
            async setVal(target) {
                const numeric = parseInt(target, 10);
                if (isNaN(numeric) || numeric < 0 || (this.total !== null && numeric > this.total)) {
                    this.inputVal = this.value;
                    return;
                }
                if (this.busy || numeric === this.value) return;
                this.busy = true;
                const prev = this.value;
                this.value = numeric;
                this.inputVal = numeric;
                if (this.total) this.percent = Math.min(100, Math.round((numeric / this.total) * 100));
                try {
                    const res = await fetch(this.url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                        },
                        body: JSON.stringify({ metric: this.metric, value: numeric })
                    });
                    const data = await res.json();
                    if (!res.ok) throw new Error(data.message || 'Could not update progress');
                    this.value = data.value;
                    this.inputVal = data.value;
                    this.percent = data.percent;
                    this.statusLabel = data.status_label;
                    this.statusColor = data.status_color_class;
                    window.dispatchEvent(new CustomEvent('yomika-toast', { detail: { message: data.message, type: 'success' } }));
                } catch (e) {
                    this.value = prev;
                    this.inputVal = prev;
                    window.dispatchEvent(new CustomEvent('yomika-toast', { detail: { message: e.message || 'Update failed', type: 'error' } }));
                } finally {
                    this.busy = false;
                }
            },
            async toggleFav() {
                const prev = this.isFavorite;
                this.isFavorite = !prev;
                try {
                    const res = await fetch(this.favUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                        }
                    });
                    if (!res.ok) throw new Error('Failed');
                } catch (e) {
                    this.isFavorite = prev;
                    window.dispatchEvent(new CustomEvent('yomika-toast', { detail: { message: 'Could not update favorite. Try again.', type: 'error' } }));
                }
            }
        };
    }
</script>
@endpush
