@props(['status'])

{{-- Coloured badge for the status of a project (an App\ProjectStatus). The text is always there, the colour only helps. --}}
@php
    $statusClasses = match ($status->value) {
        'active' => 'border-primary/30 bg-primary-soft text-primary',
        'archived' => 'border-border bg-border/40 text-muted-foreground',
        default => 'border-border text-muted-foreground',
    };
@endphp

<span {{ $attributes->class(['inline-block shrink-0 rounded-full border px-2.5 py-1 text-xs font-medium', $statusClasses]) }}>
    {{ $status->label() }}
</span>
