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
                <label for="title-title" class="field-label">Title</label>
                <input id="title-title" type="text" name="title" value="{{ old('title') }}" required class="glass-input text-sm">
                <x-field-error name="title" />
            </div>
            <div>
                <label for="title-alternative-title" class="field-label">Alternative Title</label>
                <input id="title-alternative-title" type="text" name="alternative_title" value="{{ old('alternative_title') }}" class="glass-input text-sm">
                <x-field-error name="alternative_title" />
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
            <div>
                <label for="title-media-type" class="field-label">Media Type</label>
                <select id="title-media-type" name="media_type" class="glass-input text-sm">
                    @foreach (\App\Enums\MediaType::cases() as $mt)
                        <option value="{{ $mt->value }}" @selected(old('media_type') === $mt->value)>{{ $mt->label() }}</option>
                    @endforeach
                </select>
                <x-field-error name="media_type" />
            </div>
            <div>
                <label for="title-format" class="field-label">Format</label>
                <input id="title-format" type="text" name="format" value="{{ old('format', 'TV') }}" placeholder="TV, Movie, Manga..." class="glass-input text-sm">
                <x-field-error name="format" />
            </div>
            <div>
                <label for="title-publication-status" class="field-label">Publication Status</label>
                <select id="title-publication-status" name="publication_status" class="glass-input text-sm">
                    @foreach (\App\Enums\PublicationStatus::cases() as $ps)
                        <option value="{{ $ps->value }}" @selected(old('publication_status', 'completed') === $ps->value)>{{ $ps->label() }}</option>
                    @endforeach
                </select>
                <x-field-error name="publication_status" />
            </div>
            <div>
                <label for="title-release-year" class="field-label">Release Year</label>
                <input id="title-release-year" type="number" name="release_year" value="{{ old('release_year') }}" min="1900" max="2100" class="glass-input text-sm">
                <x-field-error name="release_year" />
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label for="title-episodes-total" class="field-label">Episodes Total</label>
                <input id="title-episodes-total" type="number" name="episodes_total" value="{{ old('episodes_total') }}" min="1" class="glass-input text-sm">
                <x-field-error name="episodes_total" />
            </div>
            <div>
                <label for="title-chapters-total" class="field-label">Chapters Total</label>
                <input id="title-chapters-total" type="number" name="chapters_total" value="{{ old('chapters_total') }}" min="1" class="glass-input text-sm">
                <x-field-error name="chapters_total" />
            </div>
            <div>
                <label for="title-volumes-total" class="field-label">Volumes Total</label>
                <input id="title-volumes-total" type="number" name="volumes_total" value="{{ old('volumes_total') }}" min="1" class="glass-input text-sm">
                <x-field-error name="volumes_total" />
            </div>
        </div>

        <div>
            <label for="title-synopsis" class="field-label">Synopsis</label>
            <textarea id="title-synopsis" name="synopsis" rows="4" class="glass-input text-sm">{{ old('synopsis') }}</textarea>
            <x-field-error name="synopsis" />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <label for="title-cover" class="field-label">Cover Image</label>
                <input id="title-cover" type="file" name="cover" accept="image/*" class="text-xs">
                <x-field-error name="cover" />
            </div>
            <div>
                <label for="title-mal-id" class="field-label">MAL ID (optional)</label>
                <input id="title-mal-id" type="number" name="mal_id" value="{{ old('mal_id') }}" min="1" class="glass-input text-sm">
                <x-field-error name="mal_id" />
            </div>
            <div>
                <label for="title-mal-kind" class="field-label">MAL Kind</label>
                <select id="title-mal-kind" name="mal_kind" class="glass-input text-sm">
                    <option value="">None</option>
                    @foreach (\App\Enums\MalKind::cases() as $mk)
                        <option value="{{ $mk->value }}" @selected(old('mal_kind') === $mk->value)>{{ ucfirst($mk->value) }}</option>
                    @endforeach
                </select>
                <x-field-error name="mal_kind" />
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <fieldset>
                <legend class="field-label">Genres</legend>
                <div class="max-h-48 overflow-y-auto grid grid-cols-2 gap-1.5 p-3 rounded-xl bg-white/10 text-xs">
                    @foreach ($genres as $g)
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="genres[]" value="{{ $g->id }}" @checked(in_array($g->id, old('genres', [])))>
                            <span>{{ $g->name }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <fieldset>
                <legend class="field-label">Studios / Authors / Artists</legend>
                <div class="max-h-48 overflow-y-auto space-y-1.5 p-3 rounded-xl bg-white/10 text-xs">
                    @foreach ($creators as $c)
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="creators[]" value="{{ $c->id }}" @checked(in_array($c->id, old('creators', [])))>
                            <span>{{ $c->name }} <span class="opacity-65">({{ $c->kind->label() }})</span></span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
        </div>

        <div class="flex justify-end gap-2">
            <a href="{{ route('admin.titles.index') }}" class="glass-btn">Cancel</a>
            <button type="submit" class="glass-btn-primary">Create Title</button>
        </div>
    </form>
@endsection
