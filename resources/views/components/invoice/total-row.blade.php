@props(['label'])

{{-- One row of the totals of an invoice (subtotal, tax, total): label on the left, amount on the right. --}}
<div {{ $attributes->class('flex flex-wrap items-baseline justify-between gap-x-4') }}>
    <dt>{{ $label }}</dt>
    <dd class="ml-auto tabular-nums">{{ $slot }}</dd>
</div>
