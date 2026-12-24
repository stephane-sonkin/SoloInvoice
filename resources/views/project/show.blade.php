<x-layout :title="$project->name">
    <div class="mx-auto max-w-3xl px-6 py-8 sm:py-12">
        <a href="{{ route('project.index') }}" class="-ml-2 inline-flex min-h-11 items-center gap-x-2 rounded-lg px-2 text-sm font-medium text-muted-foreground hover:text-foreground focus-visible:outline-2 focus-visible:outline-primary" data-test="project-back">
            <x-heroicon-o-arrow-left class="size-4" aria-hidden="true" />
            Back to projects
        </a>

        <header class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            {{-- After a successful change (edit, archive, restore), the project itself reacts, not only the message. --}}
            <div @class(['min-w-0', 'success-pop' => session()->has('success')])>
                <h1 class="break-words text-3xl font-bold tracking-tight">{{ $project->name }}</h1>
                <x-status-label :status="$project->status" class="mt-2" data-test="project-status" />
            </div>

            <div x-data class="flex shrink-0 flex-col gap-2 sm:items-end">
                <div class="flex flex-wrap gap-3">
                    <button type="button" class="btn btn-outlined" @click="$dispatch('open-modal', 'edit-project')" data-test="project-edit">
                        <x-heroicon-o-pencil-square class="size-5" aria-hidden="true" />
                        Edit
                    </button>

                    {{-- Archiving can be undone with one click, so there is no confirmation. --}}
                    <form method="POST" action="{{ route('project.status.update', $project) }}">
                        @csrf
                        @method('PATCH')

                        @if ($project->status === App\ProjectStatus::Active)
                            <input type="hidden" name="status" value="{{ App\ProjectStatus::Archived->value }}">
                            <button type="submit" class="btn btn-outlined" data-test="project-archive">
                                <x-heroicon-o-archive-box class="size-5" aria-hidden="true" />
                                Archive
                            </button>
                        @else
                            <input type="hidden" name="status" value="{{ App\ProjectStatus::Active->value }}">
                            <button type="submit" class="btn btn-outlined" data-test="project-restore">
                                <x-heroicon-o-arrow-uturn-left class="size-5" aria-hidden="true" />
                                Restore
                            </button>
                        @endif
                    </form>

                    <button type="button" class="btn btn-outlined text-danger" @click="$dispatch('open-modal', 'delete-project')" data-test="project-delete">
                        <x-heroicon-o-trash class="size-5" aria-hidden="true" />
                        Delete
                    </button>
                </div>

                <x-form.error name="status" />
            </div>
        </header>

        {{-- Rates are in cents. null = not set on the project and not set in the business profile either. --}}
        @php
            $rate = $project->effectiveHourlyRate();
        @endphp

        <x-card class="mt-8" data-test="project-details">
            <dl class="divide-y divide-border">
                <x-client.detail label="Client" data-test="project-client">
                    <a href="{{ route('client.show', $project->client) }}" class="font-medium text-primary hover:underline">{{ $project->client->name }}</a>
                </x-client.detail>

                <x-client.detail label="Hourly rate" data-test="project-rate">
                    @if ($rate === null)
                        <span class="text-muted-foreground">Not set</span>
                    @else
                        ${{ number_format($rate / 100, 2) }} /h
                        @if ($project->hourly_rate === null)
                            <span class="text-muted-foreground">(default rate)</span>
                        @endif
                    @endif
                </x-client.detail>

                @if ($project->description)
                    <x-client.detail label="Description" data-test="project-description"><span class="whitespace-pre-line">{{ $project->description }}</span></x-client.detail>
                @endif
            </dl>
        </x-card>

        <x-project.modal-form :project="$project" :clients="$clients" />

        {{-- Never opens on its own: only the "Delete" button opens it. --}}
        <x-modal name="delete-project" title="Delete this project?">
            <p class="text-muted-foreground">
                <span class="break-words font-semibold text-foreground">{{ $project->name }}</span> will be deleted for good. This cannot be undone.
            </p>

            <form
                method="POST"
                action="{{ route('project.destroy', $project) }}"
                class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end"
            >
                @csrf
                @method('DELETE')

                <button type="button" class="btn btn-outlined" @click="$dispatch('close-modal')" data-test="project-delete-cancel">Cancel</button>
                <button type="submit" class="btn btn-danger" data-test="project-delete-confirm">Delete project</button>
            </form>
        </x-modal>
    </div>
</x-layout>
