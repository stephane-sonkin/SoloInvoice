@props(['label' => false, 'name', 'options' => [], 'value' => '', 'placeholder' => false])

{{-- A drop-down list. `options` is an array of id => text. The chosen value survives a validation error (old). A forged request can send a list: nothing is selected then. --}}
@php
    $selected = old($name, $value);
    $selected = is_array($selected) ? '' : (string) $selected;
@endphp

<div class="space-y-2">
    @if ($label)
        <label for="{{ $name }}" class="label">{{ $label }}</label>
    @endif

    <select name="{{ $name }}" id="{{ $name }}" class="select" {{ $attributes }}>
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif

        @foreach ($options as $optionValue => $optionText)
            <option value="{{ $optionValue }}" @selected($selected === (string) $optionValue)>{{ $optionText }}</option>
        @endforeach
    </select>

    <x-form.error name="{{ $name }}" />
</div>
