@props([
    'title',
    'value',
    'subtitle' => null,
    'accent' => false,
])

<div {{ $attributes->merge(['class' => 'glass-card p-4 sm:p-5 flex flex-col justify-between']) }}>
    <div class="text-xs font-semibold uppercase tracking-wider opacity-75">{{ $title }}</div>
    <div class="text-2xl sm:text-3xl font-extrabold mt-2 {{ $accent ? 'text-accent-text' : '' }}">{{ $value }}</div>
    @if ($subtitle)
        <div class="text-xs opacity-75 mt-1">{{ $subtitle }}</div>
    @endif
</div>
