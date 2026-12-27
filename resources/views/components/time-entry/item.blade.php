@props(['timeEntry'])

{{-- One line of the time list of a project: description and date on the left, duration on the right. --}}
<li {{ $attributes->class('-mx-3 flex flex-col gap-1 px-3 py-4 sm:flex-row sm:items-start sm:justify-between sm:gap-4') }} data-test="time-entry">
    <div class="min-w-0">
        <p class="whitespace-pre-line break-words" data-test="time-entry-description">{{ $timeEntry->description }}</p>

        <div class="mt-1 flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
            <time datetime="{{ $timeEntry->worked_on->toDateString() }}" data-test="time-entry-date">{{ $timeEntry->worked_on->format('M j, Y') }}</time>

            @unless ($timeEntry->billable)
                <span class="rounded-full border border-border px-2 py-0.5 text-xs font-medium" data-test="time-entry-non-billable">Non-billable</span>
            @endunless
        </div>
    </div>

    <p class="shrink-0 font-semibold tabular-nums" data-test="time-entry-duration">{{ App\Models\TimeEntry::formatDuration($timeEntry->minutes) }}</p>
</li>
