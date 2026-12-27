@props(['label' => false, 'name', 'type' => 'text', 'value' => ''])

{{-- The typed value survives a validation error (old). A forged request can send a list: it cannot be shown in a field. --}}
@php
    $currentValue = old($name, $value);
    $currentValue = is_array($currentValue) ? '' : $currentValue;
@endphp

<div class="space-y-2">
    @if ($label)
        <label for="{{ $name }}" class="label">{{ $label }}</label>
    @endif

    @if ($type === 'textarea')
        <textarea
            name="{{ $name }}"
            id="{{ $name }}"
            class="textarea"
            {{ $attributes }}
        >{{ $currentValue }}</textarea>
    @else
        {{-- A password is never shown again. --}}
        <input
            type="{{ $type }}"
            class="input"
            name="{{ $name }}"
            id="{{ $name }}"
            @if ($type !== 'password') value="{{ $currentValue }}" @endif
            {{ $attributes }}
        >
    @endif

    <x-form.error name="{{ $name }}" />
</div>
