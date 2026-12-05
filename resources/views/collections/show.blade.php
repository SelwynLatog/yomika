@extends('layouts.app')

@section('title', $collection->name)

@section('content')
    @php
        $isOwner = auth()->id() === $collection->user_id;
        $initialItems = $collection->titles->map(fn ($t) => [
            'id' => $t->id,
            'title' => $t->title,
            'slug' => $t->slug,
            'cover_url' => $t->cover_url,
            'format' => $t->format ?? $t->media_type->label(),
            'release_year' => $t->release_year,
            'url' => route('catalog.show', $t->slug),
            'remove_url' => route('collections.titles.remove', [$collection, $t]),
        ])->values()->all();
    @endphp

    <div x-data="collectionBoard({
            items: @js($initialItems),
            reorderUrl: '{{ route('collections.reorder', $collection) }}',
            canEdit: {{ $isOwner ? 'true' : 'false' }}
         })">
        <div class="glass-card p-6 mb-6 flex flex-wrap items-start justify-between gap-4">
            <div class="max-w-2xl">
                <div class="flex flex-wrap items-center gap-2 mb-2">
                    <span class="glass-badge {{ $collection->is_public ? 'badge-completed' : 'badge-plan' }}">
                        {{ $collection->is_public ? 'Public Collection' : 'Private Collection' }}
                    </span>
                    <span class="text-xs opacity-75">by {{ '@' . $collection->user->username }} &middot; {{ count($initialItems) }} titles</span>
                </div>
                <h1 class="text-2xl sm:text-3xl">{{ $collection->name }}</h1>
                @if ($collection->description)
                    <p class="text-sm opacity-85 mt-2">{{ $collection->description }}</p>
                @endif
                @if ($collection->is_public)
                    <div class="mt-3 text-xs opacity-80">
                        Public link: <a href="{{ route('collections.public', $collection->slug) }}" class="underline font-semibold">/c/{{ $collection->slug }}</a>
                    </div>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($isOwner)
                    <a href="{{ route('collections.edit', $collection) }}" class="glass-btn text-xs">Edit Info</a>
                    <button type="button" class="glass-btn text-xs glass-btn-danger"
                            @click="$dispatch('open-confirm', @js(['action' => route('collections.destroy', $collection), 'title' => 'Delete ' . $collection->name . '?', 'message' => 'The collection is deleted. The titles stay in the catalog and your library.', 'label' => 'Delete']))">Delete</button>
                @else
                    <button type="button" @click="$dispatch('open-report', { type: 'collection', id: {{ $collection->id }}, label: @js($collection->name) })" class="glass-btn text-xs">Report</button>
                @endif
            </div>
        </div>

        @if ($isOwner)
            <form action="{{ route('collections.titles.add', $collection) }}" method="POST" class="glass-card p-4 mb-6 flex flex-wrap items-center gap-3">
                @csrf
                <div class="flex-1 min-w-[220px]">
                    <label for="collection-add-title" class="sr-only">Title to add</label>
                    <x-title-picker id="collection-add-title" placeholder="Search a title to add..." class="text-sm" />
                </div>
                <button type="submit" class="glass-btn-primary text-xs">+ Add to Collection</button>
                <span x-show="saving" class="text-xs opacity-80">Saving order...</span>
            </form>
        @endif

        @if (empty($initialItems))
            <x-empty-state title="Collection is empty" description="Use the picker above or any title page to add stories here." />
        @else
            <p x-show="canEdit" class="text-xs opacity-75 mb-3">Drag cards or use the arrows to reorder. Changes save automatically.</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                <template x-for="(item, idx) in items" :key="item.id">
                    <div :draggable="canEdit"
                         @dragstart="dragStart(idx)"
                         @dragover.prevent="dragOver(idx)"
                         @drop.prevent="drop(idx)"
                         class="glass-card p-3 flex items-center gap-3.5 transition"
                         :class="dragIndex === idx ? 'opacity-50 scale-95' : 'cursor-grab'">
                        <span class="text-xs font-extrabold opacity-60 w-5 text-center" x-text="idx + 1"></span>
                        <a :href="item.url" class="shrink-0">
                            <img loading="lazy" decoding="async" :src="item.cover_url" :alt="item.title" class="w-14 h-20 object-cover rounded-xl border border-white/25 shadow-sm">
                        </a>
                        <div class="min-w-0 flex-1">
                            <a :href="item.url" class="font-bold text-sm hover:underline line-clamp-2" x-text="item.title"></a>
                            <div class="text-xs opacity-75 mt-0.5">
                                <span x-text="item.format"></span>
                                <template x-if="item.release_year"><span> &middot; <span x-text="item.release_year"></span></span></template>
                            </div>
                        </div>
                        <template x-if="canEdit">
                            <div class="flex flex-col gap-1">
                                <button type="button" @click="move(idx, -1)" :disabled="idx === 0" class="glass-icon-btn !w-7 !h-7 !text-sm disabled:opacity-30" :aria-label="'Move ' + item.title + ' up'">&uarr;</button>
                                <button type="button" @click="move(idx, 1)" :disabled="idx === items.length - 1" class="glass-icon-btn !w-7 !h-7 !text-sm disabled:opacity-30" :aria-label="'Move ' + item.title + ' down'">&darr;</button>
                            </div>
                        </template>
                        <template x-if="canEdit">
                            <form :action="item.remove_url" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="glass-btn glass-btn-danger !px-2.5 !py-1 text-xs" :aria-label="'Remove ' + item.title + ' from collection'">&times;</button>
                            </form>
                        </template>
                    </div>
                </template>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
<script>
    function collectionBoard(cfg) {
        return {
            items: cfg.items,
            reorderUrl: cfg.reorderUrl,
            canEdit: cfg.canEdit,
            dragIndex: null,
            saving: false,
            dragStart(idx) {
                if (!this.canEdit) return;
                this.dragIndex = idx;
            },
            dragOver(idx) {
                if (!this.canEdit || this.dragIndex === null || this.dragIndex === idx) return;
                const moved = this.items.splice(this.dragIndex, 1)[0];
                this.items.splice(idx, 0, moved);
                this.dragIndex = idx;
            },
            drop() {
                if (!this.canEdit) return;
                this.dragIndex = null;
                this.save();
            },
            move(idx, step) {
                const target = idx + step;
                if (!this.canEdit || target < 0 || target >= this.items.length) return;
                const [moved] = this.items.splice(idx, 1);
                this.items.splice(target, 0, moved);
                this.save();
            },
            async save() {
                this.saving = true;
                try {
                    const res = await fetch(this.reorderUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                        },
                        body: JSON.stringify({ title_ids: this.items.map(i => i.id) })
                    });
                    if (!res.ok) throw new Error('Could not save order');
                    window.dispatchEvent(new CustomEvent('yomika-toast', { detail: { message: 'Collection order saved.', type: 'success' } }));
                } catch (e) {
                    window.dispatchEvent(new CustomEvent('yomika-toast', { detail: { message: e.message, type: 'error' } }));
                } finally {
                    this.saving = false;
                }
            }
        };
    }
</script>
@endpush
