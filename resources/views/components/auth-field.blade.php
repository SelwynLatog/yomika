@props(['name', 'label', 'type' => 'text', 'hint' => null])

@php
    $invalid = $errors->has($name);
    $describedBy = collect([$invalid ? "{$name}-error" : null, $hint ? "{$name}-hint" : null])->filter()->implode(' ');
@endphp

<div @if ($type === 'password') x-data="{ shown: false }" @endif>
    <label for="{{ $name }}" class="auth-label">{{ $label }}</label>
    <div class="auth-control">
        <input id="{{ $name }}" name="{{ $name }}"
               @if ($type === 'password') type="password" :type="shown ? 'text' : 'password'" @else type="{{ $type }}" value="{{ old($name) }}" @endif
               @if ($invalid) aria-invalid="true" @endif
               @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
               {{ $attributes->merge(['class' => 'glass-input']) }}>
        @if ($type === 'password')
            <button type="button" class="auth-reveal" aria-controls="{{ $name }}" @click="shown = ! shown" x-text="shown ? 'Hide' : 'Show'">Show</button>
        @endif
    </div>
    @error($name)
        <p id="{{ $name }}-error" class="auth-error">{{ $message }}</p>
    @enderror
    @if ($hint)
        <p id="{{ $name }}-hint" class="auth-hint">{{ $hint }}</p>
    @endif
</div>
