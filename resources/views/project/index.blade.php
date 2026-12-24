<x-layout title="Projects">
    <div class="mx-auto max-w-6xl px-6 py-8 sm:py-12">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-3xl font-bold tracking-tight">Projects</h1>
                <p class="mt-2 text-muted-foreground">The work you do for your clients.</p>
            </div>

            {{-- A project always belongs to a client: without a client there is nothing to create. --}}
            @if ($clients->isNotEmpty())
                <button
                    x-data
                    type="button"
                    class="btn"
                    @click="$dispatch('open-modal', 'create-project')"
                    data-test="project-new"
                >
                    <x-heroicon-o-plus class="size-5" aria-hidden="true" />
                    New project
                </button>
            @endif
        </header>

        {{-- Filters: nothing to filter as long as there is no project at all. --}}
        @if ($statusCounts['all'] > 0)
            <nav class="mt-8 flex flex-wrap gap-2" aria-label="Filter projects by status">
                @foreach (['active' => 'Active', 'archived' => 'Archived', 'all' => 'All'] as $status => $label)
                    <a
                        href="{{ route('project.index', $status === 'active' ? [] : ['status' => $status]) }}"
                        @class(['btn px-3 sm:px-5', 'btn-outlined' => $currentStatus !== $status])
                        @if ($currentStatus === $status) aria-current="page" @endif
                        data-test="project-filter-{{ $status }}"
                    >
                        {{ $label }} <span class="text-xs tabular-nums">{{ $statusCounts[$status] }}</span>
                    </a>
                @endforeach
            </nav>
        @endif

        <div class="{{ $statusCounts['all'] > 0 ? 'mt-6' : 'mt-8' }}">
            @if ($clients->isEmpty())
                <x-card class="py-12 text-center" data-test="project-no-client">
                    <x-heroicon-o-users class="mx-auto size-10 text-primary" aria-hidden="true" />
                    <h2 class="mt-4 text-lg font-semibold">Add a client first</h2>
                    <p class="mx-auto mt-2 max-w-sm text-muted-foreground">Every project belongs to a client. Add your first client, then come back to create a project.</p>
                    <a href="{{ route('client.index') }}" class="btn mt-6" data-test="project-no-client-link">Go to clients</a>
                </x-card>
            @endif

            @if ($projects->isNotEmpty())
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($projects as $project)
                        <x-card
                            is="a"
                            :href="route('project.show', $project)"
                            class="min-w-0 transition-colors duration-150 hover:border-primary hover:bg-primary-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary motion-reduce:transition-none"
                            data-test="project-card"
                        >
                            <div class="flex items-start justify-between gap-x-3">
                                <h2 class="line-clamp-2 min-w-0 break-words text-lg font-semibold">{{ $project->name }}</h2>
                                <x-status-label :status="$project->status" />
                            </div>

                            <p class="mt-1 truncate text-sm font-medium text-primary">{{ $project->client->name }}</p>

                            {{-- hourly_rate is in cents. No rate on the project = the default rate of the profile. --}}
                            <p class="mt-3 text-sm text-muted-foreground">
                                @if ($project->hourly_rate !== null)
                                    ${{ number_format($project->hourly_rate / 100, 2) }} /h
                                @else
                                    Default rate
                                @endif
                            </p>
                        </x-card>
                    @endforeach
                </div>
            @elseif ($statusCounts['all'] > 0)
                {{-- There are projects, but none in this filter ("All" is never empty here). --}}
                <x-card class="py-12 text-center" data-test="project-filter-empty">
                    <x-heroicon-o-folder class="mx-auto size-10 text-primary" aria-hidden="true" />
                    @if ($currentStatus === 'archived')
                        <h2 class="mt-4 text-lg font-semibold">No archived projects</h2>
                        <p class="mx-auto mt-2 max-w-sm text-muted-foreground">Projects you archive will show up here.</p>
                    @else
                        <h2 class="mt-4 text-lg font-semibold">No active projects</h2>
                        <p class="mx-auto mt-2 max-w-sm text-muted-foreground">All your projects are archived. Restore one or create a new one.</p>
                    @endif
                </x-card>
            @elseif ($clients->isNotEmpty())
                <x-card class="py-12 text-center" data-test="project-empty">
                    <x-heroicon-o-folder class="mx-auto size-10 text-primary" aria-hidden="true" />
                    <h2 class="mt-4 text-lg font-semibold">No projects yet</h2>
                    <p class="mx-auto mt-2 max-w-sm text-muted-foreground">Create your first project to start tracking your work for a client.</p>
                </x-card>
            @endif
        </div>

        @if ($clients->isNotEmpty())
            <x-project.modal-form :clients="$clients" />
        @endif
    </div>
</x-layout>
