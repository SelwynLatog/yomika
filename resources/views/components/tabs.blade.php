@props([
    'tabs' => [],
    'active' => null,
])

<div {{ $attributes->merge(['class' => 'glass-tabs']) }}>
    @foreach ($tabs as $tab)
        @php
            $isActive = $active ? ($tab['key'] === $active) : ($tab['active'] ?? false);
        @endphp
        @if (! empty($tab['href']))
            <a href="{{ $tab['href'] }}" class="glass-tab {{ $isActive ? 'is-active' : '' }}">
                {{ $tab['label'] }}
                @if (isset($tab['count']))
                    <span class="ml-1.5 text-xs opacity-70">({{ $tab['count'] }})</span>
                @endif
            </a>
        @else
            <button type="button"
                    @if (! empty($tab['click'])) @click="{{ $tab['click'] }}" @endif
                    class="glass-tab {{ $isActive ? 'is-active' : '' }}">
                {{ $tab['label'] }}
            </button>
        @endif
    @endforeach
</div>
