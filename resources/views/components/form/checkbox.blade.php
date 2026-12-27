@props(['label', 'name', 'checked' => false])

{{--
    A checkbox with its label; the whole row is clickable (at least 44 px tall).
    An unchecked box sends nothing, so old($name, $checked) would tick it again after a validation error.
    As soon as a form has been sent back (old input exists), only what was sent counts.
--}}
@php
    $isChecked = session()->hasOldInput() ? (bool) old($name) : (bool) $checked;
@endphp

<div class="space-y-2">
    <label for="{{ $name }}" class="flex min-h-11 cursor-pointer items-center gap-x-3">
        <input
            type="checkbox"
            name="{{ $name }}"
            id="{{ $name }}"
            value="1"
            class="size-5 shrink-0 cursor-pointer accent-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
            @checked($isChecked)
            {{ $attributes }}
        >
        <span class="text-sm font-medium">{{ $label }}</span>
    </label>

    <x-form.error name="{{ $name }}" />
</div>
