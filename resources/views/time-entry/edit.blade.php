<x-layout title="Edit time">
    <div class="mx-auto w-full max-w-md px-4 pt-6">
        <x-back-link :href="route('project.show', $project)" data-test="time-entry-back">Back to project</x-back-link>
    </div>

    <x-form title="Edit time" :description="'Correct the time you spent on '.$project->name.'.'">
        <x-time-entry.form :project="$project" :time-entry="$timeEntry" />

        {{-- Deleting is apart from saving, so that one is never clicked for the other. --}}
        <div x-data class="mt-8 flex justify-center border-t border-border pt-6">
            <button type="button" class="btn btn-outlined w-full text-danger sm:w-auto" @click="$dispatch('open-modal', 'delete-time-entry')" data-test="time-entry-delete">
                <x-heroicon-o-trash class="size-5" aria-hidden="true" />
                Delete
            </button>
        </div>
    </x-form>

    {{-- Never opens on its own: only the "Delete" button opens it.
        Outside <x-form>: its entrance animation would trap a fixed dialog inside the card. --}}
    <x-modal name="delete-time-entry" title="Delete this time entry?">
        <p class="text-muted-foreground">
            <span class="font-semibold text-foreground">{{ App\Models\TimeEntry::formatDuration($timeEntry->minutes) }}</span>
            on <span class="font-semibold text-foreground">{{ $timeEntry->worked_on->format('M j, Y') }}</span>
            will be deleted for good. This cannot be undone.
        </p>

        <form
            method="POST"
            action="{{ route('time-entry.destroy', $timeEntry) }}"
            class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end"
        >
            @csrf
            @method('DELETE')

            <button type="button" class="btn btn-outlined" @click="$dispatch('close-modal')" data-test="time-entry-delete-cancel">Cancel</button>
            <button type="submit" class="btn btn-danger" data-test="time-entry-delete-confirm">Delete time</button>
        </form>
    </x-modal>
</x-layout>
