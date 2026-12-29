@props(['invoice'])

{{-- One line of the invoice list. The whole line is the link to the invoice (big target). --}}
<li data-test="invoice-row">
    <a
        href="{{ route('invoice.show', $invoice) }}"
        class="-mx-3 flex flex-col gap-3 rounded-lg px-3 py-4 transition-colors duration-150 hover:bg-primary-soft focus-visible:outline-2 focus-visible:outline-primary motion-reduce:transition-none sm:flex-row sm:items-center sm:justify-between"
        data-test="invoice-link"
    >
        <div class="min-w-0">
            <p class="font-semibold text-primary underline-offset-2" data-test="invoice-number">{{ $invoice->number }}</p>
            <p class="break-words font-medium" data-test="invoice-client-name">{{ $invoice->client->name }}</p>
            <p class="mt-1 text-sm text-muted-foreground">
                <span class="whitespace-nowrap">Issued {{ $invoice->issued_on->format('M j, Y') }}</span>
                <span aria-hidden="true">&middot;</span>
                <span class="whitespace-nowrap">Due {{ $invoice->due_on->format('M j, Y') }}</span>
            </p>
        </div>

        <div class="flex shrink-0 flex-wrap items-center justify-between gap-3 sm:justify-end">
            <p class="font-semibold tabular-nums" data-test="invoice-row-total"><x-money :cents="$invoice->total" /></p>
            <x-status-label :status="$invoice->status" data-test="invoice-row-status" />
        </div>
    </a>
</li>
