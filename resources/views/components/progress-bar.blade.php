@props([
    'value' => 0,
    'total' => null,
    'percent' => null,
    'label' => null,
])

@php
    $computedPercent = $percent;
    if ($computedPercent === null) {
        if ($total !== null && $total > 0) {
            $computedPercent = (int) min(100, round(($value / $total) * 100));
        } else {
            $computedPercent = $value > 0 ? 50 : 0;
        }
    }
@endphp

<div {{ $attributes->merge(['class' => 'w-full']) }}>
    @if ($label !== null)
        <div class="flex items-center justify-between text-xs mb-1 opacity-85">
            <span>{{ $label }}</span>
            <span class="font-semibold">{{ $computedPercent }}%</span>
        </div>
    @endif
    <div class="glass-progress">
        <div class="glass-progress-fill" style="width: {{ $computedPercent }}%"></div>
    </div>
</div>
