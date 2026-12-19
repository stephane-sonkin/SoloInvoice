@props(['label'])

{{-- One row of the client details: label on the left, value on the right (stacked on a phone). --}}
<div {{ $attributes->class('grid gap-1 py-4 first:pt-0 last:pb-0 sm:grid-cols-3 sm:gap-4') }}>
    <dt class="text-sm font-medium text-muted-foreground">{{ $label }}</dt>
    <dd class="break-words sm:col-span-2">{{ $slot }}</dd>
</div>
