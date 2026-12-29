<x-layout :title="$client->name">
    <div class="mx-auto max-w-3xl px-6 py-8 sm:py-12">
        <a href="{{ route('client.index') }}" class="-ml-2 inline-flex min-h-11 items-center gap-x-2 rounded-lg px-2 text-sm font-medium text-muted-foreground hover:text-foreground focus-visible:outline-2 focus-visible:outline-primary" data-test="client-back">
            <x-heroicon-o-arrow-left class="size-4" aria-hidden="true" />
            Back to clients
        </a>

        <header class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <h1 class="min-w-0 break-words text-3xl font-bold tracking-tight">{{ $client->name }}</h1>

            <div x-data class="flex shrink-0 flex-wrap gap-3">
                <a href="{{ route('invoice.create', ['client' => $client->slug]) }}" class="btn" data-test="client-new-invoice">
                    <x-heroicon-o-document-plus class="size-5" aria-hidden="true" />
                    New invoice
                </a>

                <button type="button" class="btn btn-outlined" @click="$dispatch('open-modal', 'edit-client')" data-test="client-edit">
                    <x-heroicon-o-pencil-square class="size-5" aria-hidden="true" />
                    Edit
                </button>
                <button type="button" class="btn btn-outlined text-danger" @click="$dispatch('open-modal', 'delete-client')" data-test="client-delete">
                    <x-heroicon-o-trash class="size-5" aria-hidden="true" />
                    Delete
                </button>
            </div>
        </header>

        <x-card class="mt-8" data-test="client-details">
            <dl class="divide-y divide-border">
                <x-client.detail label="Email" data-test="client-email">
                    <a href="mailto:{{ $client->email }}" class="font-medium text-primary hover:underline">{{ $client->email }}</a>
                </x-client.detail>

                @if ($client->company)
                    <x-client.detail label="Company" data-test="client-company">{{ $client->company }}</x-client.detail>
                @endif

                @if ($client->phone)
                    <x-client.detail label="Phone" data-test="client-phone">
                        <a href="tel:{{ $client->phone }}" class="font-medium text-primary hover:underline">{{ $client->phone }}</a>
                    </x-client.detail>
                @endif

                @if ($client->address)
                    <x-client.detail label="Address" data-test="client-address"><span class="whitespace-pre-line">{{ $client->address }}</span></x-client.detail>
                @endif

                @if ($client->notes)
                    <x-client.detail label="Notes" data-test="client-notes"><span class="whitespace-pre-line">{{ $client->notes }}</span></x-client.detail>
                @endif
            </dl>
        </x-card>

        <x-client.modal-form :client="$client" />

        {{-- Never opens on its own: only the "Delete" button opens it. --}}
        <x-modal name="delete-client" title="Delete this client?">
            <p class="text-muted-foreground">
                <span class="break-words font-semibold text-foreground">{{ $client->name }}</span> will be deleted for good. This cannot be undone.
            </p>

            <form
                method="POST"
                action="{{ route('client.destroy', $client) }}"
                class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end"
            >
                @csrf
                @method('DELETE')

                <button type="button" class="btn btn-outlined" @click="$dispatch('close-modal')" data-test="client-delete-cancel">Cancel</button>
                <button type="submit" class="btn btn-danger" data-test="client-delete-confirm">Delete client</button>
            </form>
        </x-modal>
    </div>
</x-layout>
