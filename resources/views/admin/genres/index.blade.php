@extends('layouts.app')

@section('title', 'Admin Genres')

@section('content')
    <h1 class="text-2xl sm:text-3xl font-extrabold mb-4">Genres</h1>
    @include('admin._nav')

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <form action="{{ route('admin.genres.store') }}" method="POST" class="glass-card p-5 space-y-3 h-fit">
            @csrf
            <h2 class="text-base font-bold">Add Genre</h2>
            <input type="text" name="name" required placeholder="e.g. Psychological, Slice of Life" class="glass-input text-sm">
            <button type="submit" class="w-full glass-btn-primary text-xs">+ Create Genre</button>
        </form>

        <div class="lg:col-span-2 space-y-2.5">
            @foreach ($genres as $genre)
                <div class="glass-card p-3.5 flex flex-wrap items-center justify-between gap-3">
                    <form action="{{ route('admin.genres.update', $genre) }}" method="POST" class="flex items-center gap-2 flex-1 min-w-[220px]">
                        @csrf
                        @method('PUT')
                        <input type="text" name="name" value="{{ $genre->name }}" required class="glass-input !py-1.5 text-sm flex-1">
                        <span class="text-xs opacity-75 shrink-0">{{ $genre->titles_count }} titles</span>
                        <button type="submit" class="glass-btn !py-1.5 !px-3 text-xs">Save</button>
                    </form>
                    <button type="button" class="glass-btn !py-1.5 !px-3 text-xs glass-btn-danger"
                            @click="$dispatch('open-confirm', @js(['action' => route('admin.genres.destroy', $genre), 'title' => 'Delete the ' . $genre->name . ' genre?', 'message' => 'Titles tagged with it lose this genre.', 'label' => 'Delete']))">Delete</button>
                </div>
            @endforeach
            <div class="mt-4">{{ $genres->links() }}</div>
        </div>
    </div>
@endsection
