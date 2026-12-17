@props(['is' => 'div'])

<{{ $is }} {{ $attributes->class('block rounded-2xl border border-border bg-card p-6') }}>
    {{ $slot }}
</{{ $is }}>
