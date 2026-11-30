@extends('layouts.app')

@section('title', 'Progress History')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold">Progress History</h1>
            <p class="text-xs sm:text-sm opacity-75 mt-0.5">Every episode, chapter, and volume milestone logged across your library.</p>
        </div>
        <a href="{{ route('library.index') }}" class="glass-btn text-xs">&larr; Back to Library</a>
    </div>

    @if ($logs->isEmpty())
        <x-empty-state title="No progress logged yet" description="Increment an episode or chapter in your library to see your progress timeline here." actionLabel="Open Library" :actionHref="route('library.index')" />
    @else
        <div class="space-y-2.5">
            @foreach ($logs as $log)
                @php $t = $log->libraryEntry?->title; @endphp
                <div class="glass-card p-3.5 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3 min-w-0">
                        @if ($t)
                            <a href="{{ route('catalog.show', $t->slug) }}" class="shrink-0">
                                <img src="{{ $t->cover_url }}" alt="{{ $t->title }}" class="w-10 h-14 object-cover rounded-lg border border-white/25">
                            </a>
                        @endif
                        <div class="min-w-0">
                            @if ($t)
                                <a href="{{ route('catalog.show', $t->slug) }}" class="font-bold text-sm hover:underline truncate block">{{ $t->title }}</a>
                            @else
                                <span class="font-bold text-sm">Library Entry #{{ $log->library_entry_id }}</span>
                            @endif
                            <div class="text-xs opacity-80 mt-0.5">
                                <span class="glass-badge !text-[10px] mr-1">{{ $log->metric->label() }}</span>
                                {{ $log->from_value }} &rarr; <span class="font-bold text-[#22e564]">{{ $log->to_value }}</span>
                            </div>
                        </div>
                    </div>
                    <span class="text-xs opacity-70 shrink-0">{{ $log->logged_at?->format('M j, Y H:i') }}</span>
                </div>
            @endforeach
        </div>

        <div class="mt-6">{{ $logs->links() }}</div>
    @endif
@endsection
