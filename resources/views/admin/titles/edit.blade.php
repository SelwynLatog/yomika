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
                    <label for="title-title" class="field-label">Title</label>
                    <input id="title-title" type="text" name="title" value="{{ old('title', $title->title) }}" required class="glass-input text-sm">
                    <x-field-error name="title" />
                </div>
                <div>
                    <label for="title-slug" class="field-label">Slug</label>
                    <input id="title-slug" type="text" name="slug" value="{{ old('slug', $title->slug) }}" class="glass-input text-sm">
                    <x-field-error name="slug" />
                </div>
            </div>

            <div>
                <label for="title-alternative-title" class="field-label">Alternative Title</label>
                <input id="title-alternative-title" type="text" name="alternative_title" value="{{ old('alternative_title', $title->alternative_title) }}" class="glass-input text-sm">
                <x-field-error name="alternative_title" />
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div>
                    <label for="title-media-type" class="field-label">Media Type</label>
                    <select id="title-media-type" name="media_type" class="glass-input text-sm">
                        @foreach (\App\Enums\MediaType::cases() as $mt)
                            <option value="{{ $mt->value }}" @selected($title->media_type === $mt)>{{ $mt->label() }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="media_type" />
                </div>
                <div>
                    <label for="title-format" class="field-label">Format</label>
                    <input id="title-format" type="text" name="format" value="{{ old('format', $title->format) }}" class="glass-input text-sm">
                    <x-field-error name="format" />
                </div>
                <div>
                    <label for="title-publication-status" class="field-label">Status</label>
                    <select id="title-publication-status" name="publication_status" class="glass-input text-sm">
                        @foreach (\App\Enums\PublicationStatus::cases() as $ps)
                            <option value="{{ $ps->value }}" @selected($title->publication_status === $ps)>{{ $ps->label() }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="publication_status" />
                </div>
                <div>
                    <label for="title-release-year" class="field-label">Year</label>
                    <input id="title-release-year" type="number" name="release_year" value="{{ old('release_year', $title->release_year) }}" class="glass-input text-sm">
                    <x-field-error name="release_year" />
                </div>
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label for="title-episodes-total" class="field-label">Episodes</label>
                    <input id="title-episodes-total" type="number" name="episodes_total" value="{{ old('episodes_total', $title->episodes_total) }}" min="1" class="glass-input text-sm">
                    <x-field-error name="episodes_total" />
                </div>
                <div>
                    <label for="title-chapters-total" class="field-label">Chapters</label>
                    <input id="title-chapters-total" type="number" name="chapters_total" value="{{ old('chapters_total', $title->chapters_total) }}" min="1" class="glass-input text-sm">
                    <x-field-error name="chapters_total" />
                </div>
                <div>
                    <label for="title-volumes-total" class="field-label">Volumes</label>
                    <input id="title-volumes-total" type="number" name="volumes_total" value="{{ old('volumes_total', $title->volumes_total) }}" min="1" class="glass-input text-sm">
                    <x-field-error name="volumes_total" />
                </div>
            </div>

            <div>
                <label for="title-synopsis" class="field-label">Synopsis</label>
                <textarea id="title-synopsis" name="synopsis" rows="4" class="glass-input text-sm">{{ old('synopsis', $title->synopsis) }}</textarea>
                <x-field-error name="synopsis" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-center">
                <div>
                    <label for="title-cover" class="field-label">Replace Cover</label>
                    <input id="title-cover" type="file" name="cover" accept="image/*" class="text-xs">
                    <x-field-error name="cover" />
                </div>
                <div>
                    <label for="title-mal-id" class="field-label">MAL ID</label>
                    <input id="title-mal-id" type="number" name="mal_id" value="{{ old('mal_id', $title->mal_id) }}" class="glass-input text-sm">
                    <x-field-error name="mal_id" />
                </div>
                <div>
                    <label for="title-mal-kind" class="field-label">MAL Kind</label>
                    <select id="title-mal-kind" name="mal_kind" class="glass-input text-sm">
                        <option value="">None</option>
                        @foreach (\App\Enums\MalKind::cases() as $mk)
                            <option value="{{ $mk->value }}" @selected($title->mal_kind === $mk)>{{ ucfirst($mk->value) }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="mal_kind" />
                </div>
            </div>

            @php
                $selectedGenres = $title->genres->pluck('id')->all();
                $selectedCreators = $title->creators->pluck('id')->all();
            @endphp

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <fieldset>
                    <legend class="field-label">Genres</legend>
                    <div class="max-h-44 overflow-y-auto grid grid-cols-2 gap-1.5 p-3 rounded-xl bg-white/10 text-xs">
                        @foreach ($genres as $g)
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="genres[]" value="{{ $g->id }}" @checked(in_array($g->id, $selectedGenres))>
                                <span>{{ $g->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <fieldset>
                    <legend class="field-label">Creators</legend>
                    <div class="max-h-44 overflow-y-auto space-y-1.5 p-3 rounded-xl bg-white/10 text-xs">
                        @foreach ($creators as $c)
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="creators[]" value="{{ $c->id }}" @checked(in_array($c->id, $selectedCreators))>
                                <span>{{ $c->name }} ({{ $c->kind->label() }})</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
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
                        <label for="title-related-title-id" class="field-label">Related Title</label>
                        <select id="title-related-title-id" name="related_title_id" required class="glass-input text-xs">
                            <option value="">Choose title...</option>
                            @foreach ($otherTitles as $ot)
                                <option value="{{ $ot->id }}">{{ $ot->title }} {{ $ot->format ? "({$ot->format})" : '' }}</option>
                            @endforeach
                        </select>
                        <x-field-error name="related_title_id" />
                    </div>
                    <div>
                        <label for="title-relation-type" class="field-label">Relation Type</label>
                        <select id="title-relation-type" name="relation_type" class="glass-input text-xs">
                            @foreach (\App\Enums\RelationType::cases() as $rt)
                                <option value="{{ $rt->value }}">{{ $rt->label() }}</option>
                            @endforeach
                        </select>
                        <x-field-error name="relation_type" />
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
