<x-layout :title="$project->name">
    <div class="mx-auto max-w-3xl px-6 py-8 sm:py-12">
        <a href="{{ route('project.index') }}" class="-ml-2 inline-flex min-h-11 items-center gap-x-2 rounded-lg px-2 text-sm font-medium text-muted-foreground hover:text-foreground focus-visible:outline-2 focus-visible:outline-primary" data-test="project-back">
            <x-heroicon-o-arrow-left class="size-4" aria-hidden="true" />
            Back to projects
        </a>

        <header class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h1 class="min-w-0 break-words text-3xl font-bold tracking-tight">{{ $project->name }}</h1>
            <x-status-label :status="$project->status" class="self-start" data-test="project-status" />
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
    </div>
</x-layout>
