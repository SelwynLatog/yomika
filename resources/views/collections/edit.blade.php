@extends('layouts.app')

@section('title', 'Edit Collection')

@section('content')
    <div class="max-w-xl mx-auto">
        <div class="flex items-center justify-between mb-5">
            <h1 class="text-2xl font-extrabold">Edit Collection</h1>
            <a href="{{ route('collections.show', $collection) }}" class="glass-btn text-xs">&larr; Back</a>
        </div>

        <form action="{{ route('collections.update', $collection) }}" method="POST" class="glass-card p-6 space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1.5">Collection Name</label>
                <input type="text" name="name" value="{{ old('name', $collection->name) }}" required class="glass-input">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider opacity-80 mb-1.5">Description</label>
                <textarea name="description" rows="3" class="glass-input">{{ old('description', $collection->description) }}</textarea>
            </div>

            <x-toggle name="is_public" :checked="old('is_public', $collection->is_public)" label="Public Collection" description="Visible at /c/{{ $collection->slug }}." />

            <div class="flex items-center justify-between pt-2">
                <a href="{{ route('collections.show', $collection) }}" class="glass-btn">Cancel</a>
                <button type="submit" class="glass-btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
@endsection
