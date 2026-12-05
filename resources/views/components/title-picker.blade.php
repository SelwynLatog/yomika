{{--
    Catalog search that submits a title id: replaces <select>s that listed the whole catalog.
    `selected` is a Title (or null); `media="manga"` limits results to titles with manga volumes.
--}}
@props([
    'id',
    'name' => 'title_id',
    'selected' => null,
    'media' => null,
    'placeholder' => 'Search the catalog...',
])

<div class="relative"
     x-data="Object.assign(searchSuggest({ url: '{{ route('catalog.suggest', array_filter(['media' => $media])) }}' }), {
         picked: @js($selected ? ['id' => $selected->id, 'title' => $selected->title] : null),
         choose(item) { this.picked = { id: item.id, title: item.title }; this.open = false; this.query = ''; },
     })"
     @click.outside="open = false">
    <input type="hidden" name="{{ $name }}" :value="picked ? picked.id : ''" value="{{ $selected?->id }}">

    <div x-show="picked" x-cloak class="glass-input flex items-center justify-between gap-2">
        <span class="truncate" x-text="picked && picked.title"></span>
        <button type="button" @click="picked = null; $nextTick(() => $refs.search.focus())" class="glass-icon-btn !w-6 !h-6 !text-sm" aria-label="Choose a different title">&times;</button>
    </div>

    <input x-show="!picked" x-ref="search" id="{{ $id }}" type="search" x-model="query"
           @input.debounce.180ms="fetchResults()"
           @keydown.arrow-down.prevent="move(1)"
           @keydown.arrow-up.prevent="move(-1)"
           @keydown.escape="open = false"
           @keydown.enter.prevent="if (items[activeIndex]) choose(items[activeIndex])"
           autocomplete="off" placeholder="{{ $placeholder }}" {{ $attributes->merge(['class' => 'glass-input']) }}>

    <div x-show="open && (loading || items.length > 0 || searched)" x-cloak
         class="glass-strong absolute inset-x-0 mt-2 p-2 z-50 rounded-2xl overflow-hidden">
        <div x-show="loading" class="px-3 py-2 text-xs opacity-75">Searching...</div>
        <div x-show="!loading && items.length === 0 && searched" class="px-3 py-2 text-xs opacity-75">No matching titles.</div>
        <div x-show="items.length > 0" class="max-h-72 overflow-y-auto space-y-1">
            <template x-for="(item, idx) in items" :key="item.id">
                <button type="button" @click="choose(item)" @mouseenter="activeIndex = idx"
                        :class="activeIndex === idx ? 'bg-white/20' : 'hover:bg-white/15'"
                        class="w-full text-left flex items-center gap-3 p-2 rounded-xl transition">
                    <img loading="lazy" decoding="async" :src="item.cover_url" alt="" class="w-8 h-12 object-cover rounded-lg border border-white/25 shrink-0">
                    <span class="min-w-0 flex-1">
                        <span class="block font-semibold text-sm truncate" x-text="item.title"></span>
                        <span class="block text-xs opacity-75 truncate" x-text="item.meta"></span>
                    </span>
                </button>
            </template>
        </div>
    </div>
</div>
