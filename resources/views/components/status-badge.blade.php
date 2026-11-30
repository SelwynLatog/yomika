@props([
    'status',
])

@php
    $enum = $status instanceof \App\Enums\LibraryStatus
        ? $status
        : \App\Enums\LibraryStatus::tryFrom((string) $status);
@endphp

@if ($enum)
    <span {{ $attributes->merge(['class' => 'glass-badge ' . $enum->colorClass()]) }}>
        {{ $enum->label() }}
    </span>
@endif
