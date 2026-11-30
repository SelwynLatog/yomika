@extends('layouts.app')

@section('title', 'Add Catalog Title')

@section('content')
    <div class="flex items-center justify-between mb-4">
        <h1 class="text-2xl font-extrabold">Add Catalog Title</h1>
        <a href="{{ route('admin.titles.index') }}" class="glass-btn text-xs">&larr; Back to Titles</a>
    </div>
    @include('admin._nav')

    <form action="{{ route('admin.titles.store') }}" method="POST" enctype="multipart/form-data" class="glass-card p-6 space-y-5">
        @csrf

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">Title</label>
                <input type="text" name="title" value="{{ old('title') }}" required class="glass-input text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">Alternative Title</label>
                <input type="text" name="alternative_title" value="{{ old('alternative_title') }}" class="glass-input text-sm">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">Media Type</label>
                <select name="media_type" class="glass-input text-sm">
                    @foreach (\App\Enums\MediaType::cases() as $mt)
                        <option value="{{ $mt->value }}" @selected(old('media_type') === $mt->value)>{{ $mt->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">Format</label>
                <input type="text" name="format" value="{{ old('format', 'TV') }}" placeholder="TV, Movie, Manga..." class="glass-input text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">Publication Status</label>
                <select name="publication_status" class="glass-input text-sm">
                    @foreach (\App\Enums\PublicationStatus::cases() as $ps)
                        <option value="{{ $ps->value }}" @selected(old('publication_status', 'completed') === $ps->value)>{{ $ps->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">Release Year</label>
                <input type="number" name="release_year" value="{{ old('release_year') }}" min="1900" max="2100" class="glass-input text-sm">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">Episodes Total</label>
                <input type="number" name="episodes_total" value="{{ old('episodes_total') }}" min="1" class="glass-input text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">Chapters Total</label>
                <input type="number" name="chapters_total" value="{{ old('chapters_total') }}" min="1" class="glass-input text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">Volumes Total</label>
                <input type="number" name="volumes_total" value="{{ old('volumes_total') }}" min="1" class="glass-input text-sm">
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">Synopsis</label>
            <textarea name="synopsis" rows="4" class="glass-input text-sm">{{ old('synopsis') }}</textarea>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">Cover Image</label>
                <input type="file" name="cover" accept="image/*" class="text-xs">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">MAL ID (optional)</label>
                <input type="number" name="mal_id" value="{{ old('mal_id') }}" min="1" class="glass-input text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1">MAL Kind</label>
                <select name="mal_kind" class="glass-input text-sm">
                    <option value="">None</option>
                    @foreach (\App\Enums\MalKind::cases() as $mk)
                        <option value="{{ $mk->value }}" @selected(old('mal_kind') === $mk->value)>{{ ucfirst($mk->value) }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-2">Genres</label>
                <div class="max-h-48 overflow-y-auto grid grid-cols-2 gap-1.5 p-3 rounded-xl bg-white/10 text-xs">
                    @foreach ($genres as $g)
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="genres[]" value="{{ $g->id }}" @checked(in_array($g->id, old('genres', [])))>
                            <span>{{ $g->name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-2">Studios / Authors / Artists</label>
                <div class="max-h-48 overflow-y-auto space-y-1.5 p-3 rounded-xl bg-white/10 text-xs">
                    @foreach ($creators as $c)
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="creators[]" value="{{ $c->id }}" @checked(in_array($c->id, old('creators', [])))>
                            <span>{{ $c->name }} <span class="opacity-65">({{ $c->kind->label() }})</span></span>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-2">
            <a href="{{ route('admin.titles.index') }}" class="glass-btn">Cancel</a>
            <button type="submit" class="glass-btn-primary">Create Title</button>
        </div>
    </form>
@endsection
