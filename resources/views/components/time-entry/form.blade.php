@props(['project', 'timeEntry' => new App\Models\TimeEntry()])

{{-- One form to log time on a project and to correct an entry. --}}
@php
    $isEdit = $timeEntry->exists;
    $today = now()->toDateString();
@endphp

<form
    method="POST"
    action="{{ $isEdit ? route('time-entry.update', $timeEntry) : route('time-entry.store', $project) }}"
    class="space-y-4"
    data-test="time-entry-form"
>
    @csrf

    @if ($isEdit)
        @method('PATCH')
    @endif

    <x-form.field label="Date" name="worked_on" type="date" :value="$isEdit ? $timeEntry->worked_on->toDateString() : $today" :max="$today" required />

    {{-- The duration is stored in minutes and typed as hours and minutes. --}}
    <div class="grid grid-cols-2 items-start gap-3">
        <x-form.field label="Hours" name="hours" type="number" min="0" max="24" step="1" inputmode="numeric" placeholder="0" :value="$isEdit ? intdiv($timeEntry->minutes, 60) : ''" />
        <x-form.field label="Minutes" name="minutes" type="number" min="0" max="59" step="1" inputmode="numeric" placeholder="0" :value="$isEdit ? $timeEntry->minutes % 60 : ''" />
    </div>

    <div>
        <x-form.field label="Description" name="description" type="textarea" :value="$timeEntry->description" maxlength="255" aria-describedby="description-help" required />
        <p id="description-help" class="mt-2 text-sm text-muted-foreground">This text will appear on the invoice.</p>
    </div>

    <x-form.checkbox label="Billable" name="billable" data-test="time-entry-billable" :checked="$isEdit ? $timeEntry->billable : true" />

    <div class="flex flex-col-reverse gap-3 pt-2 sm:flex-row sm:justify-end">
        <a href="{{ route('project.show', $project) }}" class="btn btn-outlined" data-test="time-entry-cancel">Cancel</a>
        <button type="submit" class="btn" data-test="time-entry-submit">
            {{ $isEdit ? 'Save changes' : 'Log time' }}
        </button>
    </div>
</form>
