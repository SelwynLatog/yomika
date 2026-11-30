@props([
    'title' => 'Nothing here yet',
    'description' => 'Start adding items to see them appear here.',
    'actionLabel' => null,
    'actionHref' => null,
])

<div {{ $attributes->merge(['class' => 'glass-card p-8 sm:p-12 text-center max-w-lg mx-auto my-6']) }}>
    <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-white/15 border border-white/30 flex items-center justify-center shadow-inner">
        <svg class="w-8 h-8 opacity-85" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.5v11m5.5-5.5h-11M5 4h14a2 2 0 012 2v12a2 2 0 01-2 2H5a2 2 0 01-2-2V6a2 2 0 012-2z"/>
        </svg>
    </div>
    <h3 class="text-lg font-bold">{{ $title }}</h3>
    <p class="text-sm opacity-75 mt-1.5">{{ $description }}</p>
    @if ($actionLabel && $actionHref)
        <div class="mt-5">
            <a href="{{ $actionHref }}" class="glass-btn-primary">{{ $actionLabel }}</a>
        </div>
    @elseif (isset($action))
        <div class="mt-5">
            {{ $action }}
        </div>
    @endif
</div>
