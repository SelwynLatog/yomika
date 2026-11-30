@extends('layouts.app')

@section('title', 'Backlog')

@section('content')
    <div x-data="{
        surpriseOpen: false,
        surpriseLoading: false,
        surprisePick: null,
        surpriseError: null,
        async pickSurprise() {
            this.surpriseOpen = true;
            this.surpriseLoading = true;
            this.surpriseError = null;
            this.surprisePick = null;
            try {
                const params = new URLSearchParams(window.location.search);
                if (!params.has('tab')) params.set('tab', '{{ $tab }}');
                const res = await fetch('{{ route('backlog.surprise') }}?' + params.toString(), {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'Nothing found');
                this.surprisePick = data;
            } catch (e) {
                this.surpriseError = e.message;
            } finally {
                this.surpriseLoading = false;
            }
        }
    }">
        <div class="flex flex-wrap items-center justify-between gap-4 mb-5">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold">Backlog</h1>
                <p class="text-xs sm:text-sm opacity-75 mt-0.5">Queue up your next watch or read with priorities and instant random picks.</p>
            </div>
            <button type="button" @click="pickSurprise()" class="glass-btn-primary">
                &#10024; Surprise Me
            </button>
        </div>

        @php
            $tabs = [
                ['key' => 'plan_to_watch', 'label' => 'Plan to Watch', 'count' => $watchCount, 'href' => route('backlog.index', ['tab' => 'plan_to_watch'])],
                ['key' => 'plan_to_read', 'label' => 'Plan to Read', 'count' => $readCount, 'href' => route('backlog.index', ['tab' => 'plan_to_read'])],
            ];
        @endphp
        <x-tabs :tabs="$tabs" :active="$tab" class="mb-5" />

        {{-- Filters --}}
        <form action="{{ route('backlog.index') }}" method="GET" class="glass-card p-4 mb-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <input type="hidden" name="tab" value="{{ $tab }}">

            <select name="priority" class="glass-input text-sm">
                <option value="">Any Priority</option>
                @foreach (\App\Enums\PriorityLevel::cases() as $prio)
                    <option value="{{ $prio->value }}" @selected(request('priority') === $prio->value)>{{ $prio->label() }} Priority</option>
                @endforeach
            </select>

            <select name="genre" class="glass-input text-sm">
                <option value="">All Genres</option>
                @foreach ($genres as $g)
                    <option value="{{ $g->slug }}" @selected(request('genre') === $g->slug)>{{ $g->name }}</option>
                @endforeach
            </select>

            <select name="length" class="glass-input text-sm">
                <option value="">Any Length</option>
                <option value="short" @selected(request('length') === 'short')>Short ({{ $tab === 'plan_to_watch' ? '<= 13 eps' : '<= 50 ch' }})</option>
                <option value="medium" @selected(request('length') === 'medium')>Medium ({{ $tab === 'plan_to_watch' ? '14 - 26 eps' : '51 - 150 ch' }})</option>
                <option value="long" @selected(request('length') === 'long')>Long ({{ $tab === 'plan_to_watch' ? '27+ eps' : '151+ ch' }})</option>
            </select>

            <select name="tag" class="glass-input text-sm">
                <option value="">Any Tag</option>
                @foreach ($tags as $t)
                    <option value="{{ $t->id }}" @selected((string) request('tag') === (string) $t->id)>#{{ $t->name }}</option>
                @endforeach
            </select>

            <div class="flex gap-2">
                <button type="submit" class="glass-btn-primary flex-1 text-xs">Apply</button>
                <a href="{{ route('backlog.index', ['tab' => $tab]) }}" class="glass-btn text-xs">Reset</a>
            </div>
        </form>

        {{-- Recently Added Strip --}}
        @if ($recentlyAdded->isNotEmpty())
            <div class="mb-7">
                <h2 class="text-sm font-bold uppercase tracking-wider opacity-75 mb-3">Recently Added to Backlog</h2>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                    @foreach ($recentlyAdded as $recent)
                        @if ($recent->title)
                            <a href="{{ route('catalog.show', $recent->title->slug) }}" class="glass-card p-2.5 flex items-center gap-2.5 hover:bg-white/20 transition">
                                <img src="{{ $recent->title->cover_url }}" alt="{{ $recent->title->title }}" class="w-10 h-14 object-cover rounded-lg border border-white/25 shrink-0">
                                <div class="min-w-0">
                                    <div class="text-xs font-bold line-clamp-2">{{ $recent->title->title }}</div>
                                    <div class="text-[10px] opacity-75 mt-0.5">{{ $recent->priority?->label() ?? 'Normal' }}</div>
                                </div>
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>
        @endif

        @if ($entries->isEmpty())
            <x-empty-state title="Nothing in this backlog queue" description="Add titles from the catalog as Plan to Watch or Plan to Read." actionLabel="Explore Catalog" :actionHref="route('catalog.index')" />
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach ($entries as $entry)
                    @if ($entry->title)
                        <div class="glass-card p-4 flex gap-4 items-center">
                            <a href="{{ route('catalog.show', $entry->title->slug) }}" class="shrink-0">
                                <img src="{{ $entry->title->cover_url }}" alt="{{ $entry->title->title }}" class="w-16 h-24 object-cover rounded-xl border border-white/25 shadow-sm">
                            </a>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                    @if ($entry->priority)
                                        <span class="glass-badge {{ $entry->priority->value === 'high' ? 'badge-dropped' : ($entry->priority->value === 'medium' ? 'badge-on-hold' : 'badge-plan') }} !text-[10px]">
                                            {{ $entry->priority->label() }} Priority
                                        </span>
                                    @endif
                                    <span class="text-[11px] opacity-75">{{ $entry->title->format ?? $entry->title->media_type->label() }}</span>
                                </div>
                                <a href="{{ route('catalog.show', $entry->title->slug) }}" class="font-bold text-sm line-clamp-2 hover:underline">
                                    {{ $entry->title->title }}
                                </a>
                                <div class="text-xs opacity-75 mt-1">
                                    @if ($entry->title->episodes_total)
                                        {{ $entry->title->episodes_total }} episodes
                                    @elseif ($entry->title->chapters_total)
                                        {{ $entry->title->chapters_total }} chapters
                                    @endif
                                </div>
                                <form action="{{ route('backlog.start', $entry) }}" method="POST" class="mt-2.5">
                                    @csrf
                                    <button type="submit" class="glass-btn-primary !py-1.5 !px-3.5 text-xs">
                                        &#9654; Start it
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>

            <div class="mt-8">{{ $entries->links() }}</div>
        @endif

        {{-- Surprise Me Animated Glass Modal --}}
        <div x-show="surpriseOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/45">
            <div @click.outside="surpriseOpen = false" x-transition class="glass-strong w-full max-w-md p-6 text-center">
                <div class="flex items-center justify-between mb-3">
                    <span class="glass-badge badge-watching">&#10024; Surprise Pick</span>
                    <button type="button" @click="surpriseOpen = false" class="opacity-70 hover:opacity-100 text-xl">&times;</button>
                </div>

                <div x-show="surpriseLoading" class="py-10 text-sm opacity-80 animate-pulse">
                    Shuffling your filtered backlog...
                </div>

                <div x-show="surpriseError" class="py-8 text-sm text-rose-200" x-text="surpriseError"></div>

                <template x-if="surprisePick">
                    <div>
                        <img :src="surprisePick.cover_url" :alt="surprisePick.title" class="w-40 h-60 object-cover rounded-2xl mx-auto border border-white/35 shadow-2xl">
                        <h3 class="text-xl font-extrabold mt-4" x-text="surprisePick.title"></h3>
                        <p class="text-xs opacity-80 mt-1">
                            <span x-text="surprisePick.format"></span>
                            <template x-if="surprisePick.release_year"><span> &middot; <span x-text="surprisePick.release_year"></span></span></template>
                            <span> &middot; Priority: <span x-text="surprisePick.priority"></span></span>
                        </p>
                        <div class="flex flex-wrap justify-center gap-1.5 mt-3">
                            <template x-for="g in surprisePick.genres" :key="g">
                                <span class="glass-badge !text-[10px]" x-text="g"></span>
                            </template>
                        </div>
                        <div class="flex items-center justify-center gap-2.5 mt-5">
                            <button type="button" @click="pickSurprise()" class="glass-btn text-xs">Roll Again</button>
                            <form :action="surprisePick.start_url" method="POST">
                                @csrf
                                <button type="submit" class="glass-btn-primary text-xs">&#9654; Start This</button>
                            </form>
                            <a :href="surprisePick.catalog_url" class="glass-btn text-xs">Details</a>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
@endsection
