<x-layout title="Invoices">
    <div class="mx-auto max-w-3xl px-6 py-8 sm:py-12">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-3xl font-bold tracking-tight">Invoices</h1>
                <p class="mt-2 text-muted-foreground">What you have billed to your clients.</p>
            </div>

            <a href="{{ route('invoice.create') }}" class="btn" data-test="invoice-new">
                <x-heroicon-o-plus class="size-5" aria-hidden="true" />
                New invoice
            </a>
        </header>

        <div class="mt-8">
            @if ($invoices->isEmpty())
                <x-card class="py-12 text-center" data-test="invoice-empty">
                    <x-heroicon-o-document-text class="mx-auto size-10 text-primary" aria-hidden="true" />
                    <h2 class="mt-4 text-lg font-semibold">No invoices yet</h2>
                    <p class="mx-auto mt-2 max-w-sm text-muted-foreground">Create your first invoice from the time you have logged for a client.</p>
                </x-card>
            @else
                <x-card class="py-2">
                    <ul class="divide-y divide-border">
                        @foreach ($invoices as $invoice)
                            <x-invoice.item :invoice="$invoice" />
                        @endforeach
                    </ul>
                </x-card>
            @endif
        </div>
    </div>
</x-layout>
