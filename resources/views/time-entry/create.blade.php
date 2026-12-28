<x-layout title="Log time">
    <div class="mx-auto w-full max-w-md px-4 pt-6">
        <x-back-link :href="route('project.show', $project)" data-test="time-entry-back">Back to project</x-back-link>
    </div>

    <x-form title="Log time" :description="'Add the time you spent on '.$project->name.'.'">
        <x-time-entry.form :project="$project" />
    </x-form>
</x-layout>
