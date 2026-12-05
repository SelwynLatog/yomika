@extends('layouts.app')

@section('title', 'Admin Titles')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4 mb-4">
        <h1 class="text-2xl sm:text-3xl">Catalog Titles</h1>
        <a href="{{ route('admin.titles.create') }}" class="glass-btn-primary text-xs">+ Add Title</a>
    </div>
    @include('admin._nav')

    <form action="{{ route('admin.titles.index') }}" method="GET" data-auto-submit class="glass-card p-4 mb-6 flex flex-wrap gap-3">
        <input type="search" aria-label="Search" name="q" value="{{ request('q') }}" placeholder="Search title, alt title, slug..." class="glass-input flex-1 min-w-[220px] text-sm">
        <select aria-label="Media type" name="media_type" class="glass-input w-44 text-sm">
            <option value="">All Media Types</option>
            @foreach (\App\Enums\MediaType::cases() as $mt)
                <option value="{{ $mt->value }}" @selected(request('media_type') === $mt->value)>{{ $mt->label() }}</option>
            @endforeach
        </select>
        <select aria-label="Catalog state" name="archived" class="glass-input w-36 text-sm">
            <option value="">Live</option>
            <option value="1" @selected(request()->boolean('archived'))>Archived</option>
        </select>
        <button type="submit" class="glass-btn-primary text-xs">Apply</button>
        <a href="{{ route('admin.titles.index') }}" class="glass-btn text-xs shrink-0">Reset</a>
    </form>

    <div class="space-y-2.5">
        @foreach ($titles as $t)
            <div class="glass-card p-3.5 flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <img src="{{ $t->cover_url }}" alt="" loading="lazy" class="w-11 h-16 object-cover rounded-lg border border-white/25 shrink-0">
                    <div class="min-w-0">
                        <a href="{{ route('catalog.show', $t->slug) }}" class="font-bold text-sm hover:underline truncate block">{{ $t->title }}</a>
                        <div class="text-xs opacity-75">
                            {{ $t->media_type->label() }} &middot; {{ $t->format ?? '—' }} &middot; {{ $t->release_year ?? 'TBA' }} &middot; {{ $t->library_entries_count }} library adds
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    @if ($t->trashed())
                        <form action="{{ route('admin.titles.restore', $t->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="glass-btn !py-1 !px-3 text-xs">Restore</button>
                        </form>
                    @else
                        <a href="{{ route('admin.titles.edit', $t) }}" class="glass-btn !py-1 !px-3 text-xs">Edit</a>
                        <button type="button" class="glass-btn !py-1 !px-3 text-xs glass-btn-danger"
                                @click="$dispatch('open-confirm', @js(['action' => route('admin.titles.destroy', $t), 'title' => 'Archive ' . $t->title . '?', 'message' => 'It disappears from the catalog and search until restored from Archived.', 'label' => 'Archive']))">Archive</button>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <div class="mt-6">{{ $titles->links() }}</div>
@endsection
