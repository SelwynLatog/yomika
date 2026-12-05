@extends('layouts.app')

@section('title', 'Admin Creators')

@section('content')
    <h1 class="text-2xl sm:text-3xl font-extrabold mb-4">Studios, Authors &amp; Artists</h1>
    @include('admin._nav')

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <form action="{{ route('admin.creators.store') }}" method="POST" class="glass-card p-5 space-y-3 h-fit">
            @csrf
            <h2 class="text-base font-bold">Add Creator / Studio</h2>
            <input type="text" name="name" required placeholder="e.g. Shaft, Naoki Urasawa" class="glass-input text-sm">
            <select name="kind" class="glass-input text-sm">
                @foreach (\App\Enums\CreatorKind::cases() as $ck)
                    <option value="{{ $ck->value }}">{{ $ck->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="w-full glass-btn-primary text-xs">+ Create</button>
        </form>

        <div class="lg:col-span-2 space-y-3">
            <form action="{{ route('admin.creators.index') }}" method="GET" data-auto-submit class="glass-card p-3 flex flex-wrap gap-2">
                <input type="search" aria-label="Search" name="q" value="{{ request('q') }}" placeholder="Search creators..." class="glass-input flex-1 text-sm">
                <select aria-label="Kind" name="kind" class="glass-input w-36 text-sm">
                    <option value="">All Kinds</option>
                    @foreach (\App\Enums\CreatorKind::cases() as $ck)
                        <option value="{{ $ck->value }}" @selected(request('kind') === $ck->value)>{{ $ck->label() }}</option>
                    @endforeach
                </select>
                <button type="submit" class="glass-btn-primary text-xs">Apply</button>
                <a href="{{ route('admin.creators.index') }}" class="glass-btn text-xs shrink-0">Reset</a>
            </form>

            @foreach ($creators as $creator)
                <div class="glass-card p-3.5 flex flex-wrap items-center justify-between gap-3">
                    <form action="{{ route('admin.creators.update', $creator) }}" method="POST" class="flex flex-wrap items-center gap-2 flex-1">
                        @csrf
                        @method('PUT')
                        <input type="text" name="name" value="{{ $creator->name }}" required class="glass-input !py-1.5 text-sm flex-1 min-w-[160px]">
                        <select name="kind" class="glass-input !py-1.5 text-xs w-28">
                            @foreach (\App\Enums\CreatorKind::cases() as $ck)
                                <option value="{{ $ck->value }}" @selected($creator->kind === $ck)>{{ $ck->label() }}</option>
                            @endforeach
                        </select>
                        <span class="text-xs opacity-75">{{ $creator->titles_count }} titles</span>
                        <button type="submit" class="glass-btn !py-1.5 !px-3 text-xs">Save</button>
                    </form>
                    <button type="button" class="glass-btn !py-1.5 !px-3 text-xs glass-btn-danger"
                            @click="$dispatch('open-confirm', @js(['action' => route('admin.creators.destroy', $creator), 'title' => 'Delete ' . $creator->name . '?', 'message' => 'It is removed from every title it is credited on.', 'label' => 'Delete']))">Delete</button>
                </div>
            @endforeach

            <div class="mt-4">{{ $creators->links() }}</div>
        </div>
    </div>
@endsection
