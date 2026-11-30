@props(['strong' => false, 'padding' => 'p-5'])

<div {{ $attributes->merge(['class' => ($strong ? 'glass-strong ' : 'glass-card ') . $padding]) }}>
    {{ $slot }}
</div>
