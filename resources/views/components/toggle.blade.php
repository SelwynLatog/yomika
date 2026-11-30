@props([
    'name' => null,
    'checked' => false,
    'label' => '',
    'description' => null,
    'id' => null,
])

@php
    $inputId = $id ?: ($name ? 'toggle_' . str_replace(['[', ']'], '_', $name) : uniqid('toggle_'));
@endphp

<label for="{{ $inputId }}" {{ $attributes->merge(['class' => 'flex items-start gap-4 cursor-pointer py-2.5']) }}>
    <span class="relative inline-flex items-center mt-0.5">
        <input type="checkbox"
               id="{{ $inputId }}"
               @if ($name) name="{{ $name }}" value="1" @endif
               @checked($checked)
               class="sr-only">
        <span class="glass-toggle">
            <span class="glass-toggle-thumb"></span>
        </span>
    </span>
    <span class="flex-1 min-w-0">
        <span class="block text-sm font-semibold">{{ $label }}</span>
        @if ($description)
            <span class="block text-xs opacity-75 mt-0.5">{{ $description }}</span>
        @endif
    </span>
</label>
