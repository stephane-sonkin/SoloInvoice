@props(['project' => new App\Models\Project(), 'clients'])

{{-- One form to create and to edit a project. It opens on its own if the server found errors in its own fields
    (an error on `status`, sent by the Archive / Restore buttons, does not open it). --}}
@php
    $isEdit = $project->exists;

    // Rates are stored in cents (8550) but typed in dollars (85.50). Empty stays empty.
    $defaultRate = auth()->user()->default_hourly_rate;
    $projectRate = $project->hourly_rate === null ? '' : number_format($project->hourly_rate / 100, 2, '.', '');
@endphp

<x-modal
    :name="$isEdit ? 'edit-project' : 'create-project'"
    :title="$isEdit ? 'Edit project' : 'New project'"
    :open="$errors->hasAny(['client_id', 'name', 'description', 'hourly_rate'])"
>
    <form
        method="POST"
        action="{{ $isEdit ? route('project.update', $project) : route('project.store') }}"
        class="space-y-4"
        data-test="project-form"
    >
        @csrf

        @if ($isEdit)
            @method('PATCH')
        @endif

        <x-form.select
            label="Client"
            name="client_id"
            :options="$clients->pluck('name', 'id')->all()"
            :value="$project->client_id"
            placeholder="Choose a client"
            required
        />

        <x-form.field label="Name" name="name" :value="$project->name" required maxlength="255" autocomplete="off" />

        <x-form.field label="Description" name="description" type="textarea" :value="$project->description" maxlength="2000" />

        <div>
            <x-form.field
                label="Hourly rate ($)"
                name="hourly_rate"
                type="number"
                step="0.01"
                min="0"
                max="10000"
                inputmode="decimal"
                :value="$projectRate"
                :placeholder="$defaultRate === null ? null : number_format($defaultRate / 100, 2, '.', '')"
            />
            <p class="mt-2 text-sm text-muted-foreground">
                Leave blank to use your default rate.
                @if ($defaultRate !== null)
                    Your default rate is ${{ number_format($defaultRate / 100, 2) }} /h.
                @endif
            </p>
        </div>

        <div class="flex flex-col-reverse gap-3 pt-2 sm:flex-row sm:justify-end">
            <button type="button" class="btn btn-outlined" @click="$dispatch('close-modal')" data-test="project-cancel">Cancel</button>
            <button type="submit" class="btn" data-test="project-submit">
                {{ $isEdit ? 'Save changes' : 'Create project' }}
            </button>
        </div>
    </form>
</x-modal>
