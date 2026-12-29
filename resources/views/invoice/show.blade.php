<x-layout :title="'Invoice '.$invoice->number">
    <div class="mx-auto max-w-3xl px-4 py-8 sm:px-6 sm:py-12">
        <x-back-link :href="route('invoice.index')" data-test="invoice-back">Back to invoices</x-back-link>

        {{-- Just created: the invoice itself reacts, not only the message. --}}
        <header @class(['mt-4 flex flex-wrap items-center gap-3', 'success-pop' => session()->has('success')])>
            <h1 class="break-words text-3xl font-bold tracking-tight" data-test="invoice-title">Invoice {{ $invoice->number }}</h1>
            <x-status-label :status="$invoice->status" data-test="invoice-status" />
        </header>

        <x-card class="mt-6 p-4 sm:p-8" data-test="invoice-document">
            <div class="grid gap-6 sm:grid-cols-2">
                <section class="min-w-0 break-words" data-test="invoice-from">
                    <h2 class="text-sm font-medium text-muted-foreground">From</h2>
                    <p class="mt-1 font-semibold">{{ $invoice->user->business_name }}</p>

                    @if ($invoice->user->address)
                        <p class="whitespace-pre-line">{{ $invoice->user->address }}</p>
                    @endif

                    @if ($invoice->user->phone)
                        <p>{{ $invoice->user->phone }}</p>
                    @endif

                    <p>{{ $invoice->user->email }}</p>

                    {{-- The number is only printed on an invoice that charges the tax. --}}
                    @if ($invoice->tax_rate > 0 && $invoice->user->tax_number)
                        <p class="mt-1 text-sm text-muted-foreground" data-test="invoice-tax-number">GST/HST number: {{ $invoice->user->tax_number }}</p>
                    @endif
                </section>

                <section class="min-w-0 break-words" data-test="invoice-to">
                    <h2 class="text-sm font-medium text-muted-foreground">Billed to</h2>
                    <p class="mt-1 font-semibold">{{ $invoice->client->name }}</p>

                    @if ($invoice->client->company)
                        <p>{{ $invoice->client->company }}</p>
                    @endif

                    @if ($invoice->client->address)
                        <p class="whitespace-pre-line">{{ $invoice->client->address }}</p>
                    @endif

                    <p>{{ $invoice->client->email }}</p>
                </section>
            </div>

            <dl class="mt-6 flex flex-wrap gap-x-10 gap-y-3 border-t border-border pt-4">
                <div data-test="invoice-issued-on">
                    <dt class="text-sm font-medium text-muted-foreground">Issued</dt>
                    <dd><time datetime="{{ $invoice->issued_on->toDateString() }}">{{ $invoice->issued_on->format('M j, Y') }}</time></dd>
                </div>
                <div data-test="invoice-due-on">
                    <dt class="text-sm font-medium text-muted-foreground">Due</dt>
                    <dd><time datetime="{{ $invoice->due_on->toDateString() }}">{{ $invoice->due_on->format('M j, Y') }}</time></dd>
                </div>
            </dl>

            {{-- On a phone each row is stacked (description, then the figures with their own label). --}}
            <table class="mt-6 w-full text-left max-sm:block" data-test="invoice-lines">
                <caption class="sr-only">Invoice lines</caption>
                <thead class="border-b border-border text-sm text-muted-foreground max-sm:sr-only">
                    <tr>
                        <th scope="col" class="w-full py-2 pr-3 font-medium">Description</th>
                        <th scope="col" class="px-3 py-2 text-right font-medium">Hours</th>
                        <th scope="col" class="px-3 py-2 text-right font-medium">Rate</th>
                        <th scope="col" class="py-2 pl-3 text-right font-medium">Amount</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border border-b border-border max-sm:block max-sm:border-t">
                    @foreach ($invoice->lines as $line)
                        <tr class="align-top max-sm:flex max-sm:flex-wrap max-sm:items-baseline max-sm:justify-between max-sm:gap-x-3 max-sm:py-3" data-test="invoice-line">
                            <td class="wrap-anywhere max-sm:w-full sm:py-3 sm:pr-3">
                                <p class="whitespace-pre-line">{{ $line->description }}</p>

                                @if ($line->worked_on)
                                    <time class="text-sm text-muted-foreground" datetime="{{ $line->worked_on->toDateString() }}">{{ $line->worked_on->format('M j, Y') }}</time>
                                @endif
                            </td>
                            <td class="whitespace-nowrap tabular-nums max-sm:text-sm sm:px-3 sm:py-3 sm:text-right">
                                <span class="text-muted-foreground sm:hidden">Hours</span>
                                {{ $line->quantity }}
                            </td>
                            <td class="whitespace-nowrap tabular-nums max-sm:text-sm sm:px-3 sm:py-3 sm:text-right">
                                <span class="text-muted-foreground sm:hidden">Rate</span>
                                <x-money :cents="$line->unit_price" />
                            </td>
                            <td class="whitespace-nowrap font-semibold tabular-nums max-sm:ml-auto sm:py-3 sm:pl-3 sm:text-right">
                                <span class="sr-only sm:hidden">Amount</span>
                                <x-money :cents="$line->amount" />
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <dl class="ml-auto mt-4 space-y-2 sm:max-w-72">
                <x-invoice.total-row label="Subtotal" data-test="invoice-subtotal">
                    <x-money :cents="$invoice->subtotal" />
                </x-invoice.total-row>

                @if ($invoice->tax_rate > 0)
                    <x-invoice.total-row :label="'HST ('.$invoice->tax_rate.'%)'" data-test="invoice-tax">
                        <x-money :cents="$invoice->tax" />
                    </x-invoice.total-row>
                @endif

                <x-invoice.total-row label="Total" class="border-t border-border pt-2 text-xl font-bold" data-test="invoice-total">
                    <x-money :cents="$invoice->total" />
                </x-invoice.total-row>
            </dl>
        </x-card>
    </div>
</x-layout>
