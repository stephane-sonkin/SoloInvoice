<x-layout title="Log time">
    <div class="mx-auto w-full max-w-md px-4 pt-6">
        <a href="{{ route('project.show', $project) }}" class="-ml-2 inline-flex min-h-11 items-center gap-x-2 rounded-lg px-2 text-sm font-medium text-muted-foreground hover:text-foreground focus-visible:outline-2 focus-visible:outline-primary" data-test="time-entry-back">
            <x-heroicon-o-arrow-left class="size-4" aria-hidden="true" />
            Back to project
        </a>
    </div>

    <x-form title="Log time" :description="'Add the time you spent on '.$project->name.'.'">
        <form method="POST" action="{{ route('time-entry.store', $project) }}" class="space-y-4" data-test="time-entry-form">
            @csrf

            <x-form.field label="Date" name="worked_on" type="date" :value="now()->toDateString()" :max="now()->toDateString()" required />

            <div class="grid grid-cols-2 items-start gap-3">
                <x-form.field label="Hours" name="hours" type="number" min="0" max="24" step="1" inputmode="numeric" placeholder="0" />
                <x-form.field label="Minutes" name="minutes" type="number" min="0" max="59" step="1" inputmode="numeric" placeholder="0" />
            </div>

            <div>
                <x-form.field label="Description" name="description" type="textarea" maxlength="255" aria-describedby="description-help" required />
                <p id="description-help" class="mt-2 text-sm text-muted-foreground">This text will appear on the invoice.</p>
            </div>

            <x-form.checkbox label="Billable" name="billable" data-test="time-entry-billable" checked />

            <div class="flex flex-col-reverse gap-3 pt-2 sm:flex-row sm:justify-end">
                <a href="{{ route('project.show', $project) }}" class="btn btn-outlined" data-test="time-entry-cancel">Cancel</a>
                <button type="submit" class="btn" data-test="time-entry-submit">Log time</button>
            </div>
        </form>
    </x-form>
</x-layout>
