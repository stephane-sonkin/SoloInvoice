@props(['timeEntry', 'checked' => false])

{{--
    One time entry that can be put on a new invoice, with its checkbox (used inside x-data="invoiceDraft").
    Without an hourly rate there is no amount: the box is disabled and a link leads to the project.
    The link stays outside the label, so clicking it never ticks the box.
--}}
@php
    $project = $timeEntry->project;
    $rate = $project->effectiveHourlyRate();
    $id = 'time-entry-'.$timeEntry->id;
@endphp

<li class="py-2" data-test="invoice-time-entry">
    <label
        for="{{ $id }}"
        @class([
            '-mx-3 flex min-h-11 items-start gap-x-3 rounded-lg px-3 py-2 transition-colors duration-150 motion-reduce:transition-none',
            'cursor-pointer hover:bg-primary-soft has-checked:bg-primary-soft' => $rate !== null,
        ])
    >
        <input
            type="checkbox"
            name="time_entries[]"
            id="{{ $id }}"
            value="{{ $timeEntry->id }}"
            class="mt-0.5 size-5 shrink-0 accent-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary enabled:cursor-pointer"
            @if ($rate === null)
                disabled
            @else
                x-model="selected"
                @checked($checked)
            @endif
            data-test="invoice-time-checkbox"
        >

        <span class="min-w-0 flex-1">
            <span class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-muted-foreground">
                <time datetime="{{ $timeEntry->worked_on->toDateString() }}">{{ $timeEntry->worked_on->format('M j, Y') }}</time>
                <span aria-hidden="true">&middot;</span>
                <span class="min-w-0 break-words">{{ $project->name }}</span>

                @if ($project->isArchived())
                    <x-status-label :status="$project->status" />
                @endif
            </span>

            <span class="mt-1 block whitespace-pre-line break-words">{{ $timeEntry->description }}</span>

            <span class="mt-1 flex flex-wrap items-baseline justify-between gap-x-4 text-sm" data-test="invoice-time-amount">
                @if ($rate === null)
                    <span class="text-muted-foreground">{{ $timeEntry->billedQuantity() }} h</span>
                    <span class="font-medium text-danger">No hourly rate</span>
                @else
                    <span class="text-muted-foreground">{{ $timeEntry->billedQuantity() }} h &times; <x-money :cents="$rate" /></span>
                    <span class="ml-auto text-base font-semibold tabular-nums"><x-money :cents="$timeEntry->billedAmount()" /></span>
                @endif
            </span>
        </span>
    </label>

    @if ($rate === null)
        <a
            href="{{ route('project.show', $project) }}"
            class="ml-6 inline-flex min-h-11 items-center rounded-lg px-2 text-sm font-medium text-primary underline underline-offset-2 focus-visible:outline-2 focus-visible:outline-primary"
            data-test="invoice-add-rate"
        >
            Add an hourly rate<span class="sr-only"> to the project {{ $project->name }}</span>
        </a>
    @endif
</li>
