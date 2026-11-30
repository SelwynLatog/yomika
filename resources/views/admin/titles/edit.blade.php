@extends('layouts.app')

@section('title', 'Edit Title: ' . $title->title)

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4 mb-4">
        <h1 class="text-2xl font-extrabold truncate">Edit: {{ $title->title }}</h1>
        <div class="flex gap-2">
            <a href="{{ route('catalog.show', $title->slug) }}" class="glass-btn text-xs">View Public Page</a>
            <a href="{{ route('admin.titles.index') }}" class="glass-btn text-xs">&larr; Back</a>
        </div>
    </div>
    @include('admin._nav')

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <form action="{{ route('admin.titles.update', $title) }}" method="POST" enctype="multipart/form-data" class="glass-card p-6 space-y-4 lg:col-span-2">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">Title</label>
                    <input type="text" name="title" value="{{ old('title', $title->title) }}" required class="glass-input text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">Slug</label>
                    <input type="text" name="slug" value="{{ old('slug', $title->slug) }}" class="glass-input text-sm">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">Alternative Title</label>
                <input type="text" name="alternative_title" value="{{ old('alternative_title', $title->alternative_title) }}" class="glass-input text-sm">
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">Media Type</label>
                    <select name="media_type" class="glass-input text-sm">
                        @foreach (\App\Enums\MediaType::cases() as $mt)
                            <option value="{{ $mt->value }}" @selected($title->media_type === $mt)>{{ $mt->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">Format</label>
                    <input type="text" name="format" value="{{ old('format', $title->format) }}" class="glass-input text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">Status</label>
                    <select name="publication_status" class="glass-input text-sm">
                        @foreach (\App\Enums\PublicationStatus::cases() as $ps)
                            <option value="{{ $ps->value }}" @selected($title->publication_status === $ps)>{{ $ps->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">Year</label>
                    <input type="number" name="release_year" value="{{ old('release_year', $title->release_year) }}" class="glass-input text-sm">
                </div>
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">Episodes</label>
                    <input type="number" name="episodes_total" value="{{ old('episodes_total', $title->episodes_total) }}" min="1" class="glass-input text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">Chapters</label>
                    <input type="number" name="chapters_total" value="{{ old('chapters_total', $title->chapters_total) }}" min="1" class="glass-input text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">Volumes</label>
                    <input type="number" name="volumes_total" value="{{ old('volumes_total', $title->volumes_total) }}" min="1" class="glass-input text-sm">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">Synopsis</label>
                <textarea name="synopsis" rows="4" class="glass-input text-sm">{{ old('synopsis', $title->synopsis) }}</textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-center">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">Replace Cover</label>
                    <input type="file" name="cover" accept="image/*" class="text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">MAL ID</label>
                    <input type="number" name="mal_id" value="{{ old('mal_id', $title->mal_id) }}" class="glass-input text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">MAL Kind</label>
                    <select name="mal_kind" class="glass-input text-sm">
                        <option value="">None</option>
                        @foreach (\App\Enums\MalKind::cases() as $mk)
                            <option value="{{ $mk->value }}" @selected($title->mal_kind === $mk)>{{ ucfirst($mk->value) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            @php
                $selectedGenres = $title->genres->pluck('id')->all();
                $selectedCreators = $title->creators->pluck('id')->all();
            @endphp

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-2">Genres</label>
                    <div class="max-h-44 overflow-y-auto grid grid-cols-2 gap-1.5 p-3 rounded-xl bg-white/10 text-xs">
                        @foreach ($genres as $g)
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="genres[]" value="{{ $g->id }}" @checked(in_array($g->id, $selectedGenres))>
                                <span>{{ $g->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-2">Creators</label>
                    <div class="max-h-44 overflow-y-auto space-y-1.5 p-3 rounded-xl bg-white/10 text-xs">
                        @foreach ($creators as $c)
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="creators[]" value="{{ $c->id }}" @checked(in_array($c->id, $selectedCreators))>
                                <span>{{ $c->name }} ({{ $c->kind->label() }})</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="glass-btn-primary">Save Changes</button>
            </div>
        </form>

        {{-- Relations Editor --}}
        <div class="space-y-4">
            <div class="glass-card p-5">
                <img src="{{ $title->cover_url }}" alt="{{ $title->title }}" class="w-36 h-52 object-cover rounded-2xl mx-auto border border-white/30 shadow-lg mb-4">
                <h2 class="text-base font-bold mb-3">Title Relations</h2>

                <form action="{{ route('admin.titles.relations.store', $title) }}" method="POST" class="space-y-3 text-xs mb-4">
                    @csrf
                    <div>
                        <label class="block opacity-75 mb-1">Related Title</label>
                        <select name="related_title_id" required class="glass-input text-xs">
                            <option value="">Choose title...</option>
                            @foreach ($otherTitles as $ot)
                                <option value="{{ $ot->id }}">{{ $ot->title }} {{ $ot->format ? "({$ot->format})" : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block opacity-75 mb-1">Relation Type</label>
                        <select name="relation_type" class="glass-input text-xs">
                            @foreach (\App\Enums\RelationType::cases() as $rt)
                                <option value="{{ $rt->value }}">{{ $rt->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="w-full glass-btn-primary text-xs">+ Link Relation</button>
                </form>

                <div class="space-y-2 text-xs">
                    @forelse ($relatedTitles as $rel)
                        <div class="p-2.5 rounded-xl bg-white/10 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <span class="glass-badge !text-[10px]">{{ $rel->label }}{{ $rel->is_inverse ? ' (inverse)' : '' }}</span>
                                <div class="font-semibold truncate mt-1">{{ $rel->title->title }}</div>
                            </div>
                            <form action="{{ route('admin.titles.relations.destroy', [$title, $rel->relation_id]) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-rose-200 hover:underline">&times;</button>
                            </form>
                        </div>
                    @empty
                        <p class="opacity-75">No relations linked yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
