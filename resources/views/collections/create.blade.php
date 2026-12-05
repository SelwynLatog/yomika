@extends('layouts.app')

@section('title', 'New Collection')

@section('content')
    <div class="max-w-xl mx-auto">
        <div class="flex items-center justify-between mb-5">
            <h1 class="text-2xl font-extrabold">Create Collection</h1>
            <a href="{{ route('collections.index') }}" class="glass-btn text-xs">&larr; Back</a>
        </div>

        <form action="{{ route('collections.store') }}" method="POST" class="glass-card p-6 space-y-4">
            @csrf

            <div>
                <label for="collection-name" class="field-label">Collection Name</label>
                <input id="collection-name" type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. Comfort Anime, Late Night Classics" class="glass-input">
                <x-field-error name="name" />
            </div>

            <div>
                <label for="collection-description" class="field-label">Description</label>
                <textarea id="collection-description" name="description" rows="3" placeholder="What ties this collection together?" class="glass-input">{{ old('description') }}</textarea>
                <x-field-error name="description" />
            </div>

            <x-toggle name="is_public" :checked="old('is_public', false)" label="Make Collection Public" description="Anyone with the /c/slug link can browse this curated list." />

            <div class="flex justify-end gap-2 pt-2">
                <a href="{{ route('collections.index') }}" class="glass-btn">Cancel</a>
                <button type="submit" class="glass-btn-primary">Create Collection</button>
            </div>
        </form>
    </div>
@endsection
