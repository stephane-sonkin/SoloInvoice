@props(['timeEntry', 'editable' => false])

{{--
    One line of the time list of a project: description and date on the left, duration on the right.
    `editable` shows the "Edit" link (not on an archived project): the page decides, so no query per line.
    Invoiced time cannot be changed anymore: a badge leading to the invoice replaces that link.
--}}
@php
    $date = $timeEntry->worked_on->format('M j, Y');
    $descriptionId = 'time-entry-'.$timeEntry->id.'-description';
    $invoice = $timeEntry->isInvoiced() ? $timeEntry->invoiceLine?->invoice : null;
@endphp

<li {{ $attributes->class('-mx-3 flex flex-col gap-1 px-3 py-4 sm:flex-row sm:items-start sm:justify-between sm:gap-4') }} data-test="time-entry">
    <div class="min-w-0">
        <p id="{{ $descriptionId }}" class="whitespace-pre-line break-words" data-test="time-entry-description">{{ $timeEntry->description }}</p>

        <div class="mt-1 flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
            <time datetime="{{ $timeEntry->worked_on->toDateString() }}" data-test="time-entry-date">{{ $date }}</time>

            @unless ($timeEntry->billable)
                <span class="rounded-full border border-border px-2 py-0.5 text-xs font-medium" data-test="time-entry-non-billable">Non-billable</span>
            @endunless

            @if ($invoice)
                {{-- The negative margin keeps a 44 px target without making the line taller. --}}
                <a
                    href="{{ route('invoice.show', $invoice) }}"
                    class="group -my-2.5 inline-flex min-h-11 items-center rounded-lg focus-visible:outline-2 focus-visible:outline-primary"
                    aria-describedby="{{ $descriptionId }}"
                    data-test="time-entry-invoiced"
                >
                    <span class="rounded-full border border-primary/30 bg-primary-soft px-2 py-0.5 text-xs font-medium text-primary group-hover:border-primary">Invoiced<span class="sr-only"> on invoice {{ $invoice->number }}</span></span>
                </a>
            @endif
        </div>
    </div>

    <div class="flex shrink-0 items-start justify-between gap-3">
        <p class="font-semibold tabular-nums" data-test="time-entry-duration">{{ App\Models\TimeEntry::formatDuration($timeEntry->minutes) }}</p>

        @if ($editable && ! $timeEntry->isInvoiced())
            {{-- Used often, so it stays quiet. The negative margin keeps a 44 px target without making the line taller. --}}
            <a
                href="{{ route('time-entry.edit', $timeEntry) }}"
                class="-my-2.5 -mr-2 inline-flex min-h-11 min-w-11 items-center justify-center gap-x-1.5 rounded-lg px-2 text-sm font-medium text-muted-foreground hover:bg-primary-soft hover:text-foreground focus-visible:outline-2 focus-visible:outline-primary"
                aria-describedby="{{ $descriptionId }}"
                data-test="time-entry-edit"
            >
                <x-heroicon-o-pencil-square class="size-4" aria-hidden="true" />
                <span>Edit<span class="sr-only"> time of {{ $date }}</span></span>
            </a>
        @endif
    </div>
</li>
