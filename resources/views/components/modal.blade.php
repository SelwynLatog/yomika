{{--
    Accessible glass dialog. `show` is the Alpine expression that opens it; `title` is static text,
    `titleExpr` an Alpine expression for a dynamic heading. Escape, outside click and the close button
    all close it; focus is trapped inside while it is open and the panel scrolls on short screens.
--}}
@props([
    'show',
    'title' => '',
    'titleExpr' => null,
    'maxWidth' => 'max-w-md',
])

@php $headingId = 'dialog-' . \Illuminate\Support\Str::random(8); @endphp

<div x-show="{{ $show }}" x-cloak x-transition.opacity
     @keydown.escape.window="{{ $show }} = false"
     class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/45"
     role="dialog" aria-modal="true" aria-labelledby="{{ $headingId }}">
    <div x-trap.noscroll="{{ $show }}" @click.outside="{{ $show }} = false"
         {{ $attributes->merge(['class' => "glass-strong w-full {$maxWidth} p-6 max-h-[calc(100dvh-2rem)] overflow-y-auto"]) }}>
        <div class="flex items-center justify-between gap-3 mb-4">
            <h2 id="{{ $headingId }}" class="text-lg font-bold truncate" @if ($titleExpr) x-text="{{ $titleExpr }}" @endif>{{ $title }}</h2>
            <button type="button" @click="{{ $show }} = false" class="glass-icon-btn" aria-label="Close">&times;</button>
        </div>
        {{ $slot }}
    </div>
</div>
