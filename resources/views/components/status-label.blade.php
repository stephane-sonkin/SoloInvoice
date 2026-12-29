@props(['status'])

{{-- Coloured badge for the status of a project (App\ProjectStatus) or of an invoice (App\InvoiceStatus). The text is always there, the colour only helps. --}}
@php
    $statusClasses = match ($status->value) {
        'active', 'paid' => 'border-primary/30 bg-primary-soft text-primary',
        'archived' => 'border-border bg-border/40 text-muted-foreground',
        'draft' => 'border-dashed border-muted-foreground/50 text-muted-foreground',
        'sent' => 'border-info/30 bg-info-soft text-info',
        'cancelled' => 'border-danger/30 bg-danger-soft text-danger',
        default => 'border-border text-muted-foreground',
    };
@endphp

<span {{ $attributes->class(['inline-block shrink-0 rounded-full border px-2.5 py-1 text-xs font-medium', $statusClasses]) }}>
    {{ $status->label() }}
</span>
