<x-layout title="Clients">
    <div class="mx-auto max-w-6xl px-6 py-8 sm:py-12">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-3xl font-bold tracking-tight">Clients</h1>
                <p class="mt-2 text-muted-foreground">The people and companies you work for.</p>
            </div>

            <button
                x-data
                type="button"
                class="btn"
                @click="$dispatch('open-modal', 'create-client')"
                data-test="client-new"
            >
                <x-heroicon-o-plus class="size-5" aria-hidden="true" />
                New client
            </button>
        </header>

        <div class="mt-8">
            @if ($clients->isEmpty())
                <x-card class="py-12 text-center" data-test="client-empty">
                    <x-heroicon-o-users class="mx-auto size-10 text-primary" aria-hidden="true" />
                    <h2 class="mt-4 text-lg font-semibold">No clients yet</h2>
                    <p class="mx-auto mt-2 max-w-sm text-muted-foreground">Add your first client to start tracking projects and sending invoices.</p>
                </x-card>
            @else
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($clients as $client)
                        <x-card
                            is="a"
                            :href="route('client.show', $client)"
                            class="min-w-0 transition-colors duration-150 hover:border-primary hover:bg-primary-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary motion-reduce:transition-none"
                            data-test="client-card"
                        >
                            <h2 class="line-clamp-2 break-words text-lg font-semibold">{{ $client->name }}</h2>

                            @if ($client->company)
                                <p class="mt-1 truncate text-sm font-medium text-primary">{{ $client->company }}</p>
                            @endif

                            <p class="mt-3 truncate text-sm text-muted-foreground">{{ $client->email }}</p>
                        </x-card>
                    @endforeach
                </div>
            @endif
        </div>

        <x-client.modal-form />
    </div>
</x-layout>
