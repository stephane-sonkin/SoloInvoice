<x-layout title="New invoice">
    <div class="mx-auto max-w-3xl px-6 py-8 sm:py-12">
        <x-back-link :href="route('invoice.index')" data-test="invoice-back">Back to invoices</x-back-link>

        <header class="mt-4">
            <h1 class="text-3xl font-bold tracking-tight">New invoice</h1>
            <p class="mt-2 text-muted-foreground">Bill the time you have not invoiced yet.</p>
        </header>

        @if ($client === null)
            {{-- Step 1: choose the client. A GET form, so the client ends up in the address. --}}
            <div class="mt-8 space-y-4">
                <x-form.error name="client_id" />

                @if ($clients->isEmpty())
                    <x-card class="py-12 text-center" data-test="invoice-no-client">
                        <x-heroicon-o-users class="mx-auto size-10 text-primary" aria-hidden="true" />
                        <h2 class="mt-4 text-lg font-semibold">Add a client first</h2>
                        <p class="mx-auto mt-2 max-w-sm text-muted-foreground">An invoice is always sent to a client. Add your first client, then come back to create an invoice.</p>
                        <a href="{{ route('client.index') }}" class="btn mt-6" data-test="invoice-no-client-link">Go to clients</a>
                    </x-card>
                @else
                    <x-card>
                        <form method="GET" action="{{ route('invoice.create') }}" class="space-y-4" data-test="invoice-client-form">
                            <x-form.select label="Client" name="client" :options="$clients->pluck('name', 'slug')" placeholder="Choose a client" required />

                            <button type="submit" class="btn btn-block" data-test="invoice-client-submit">Continue</button>
                        </form>
                    </x-card>
                @endif
            </div>
        @else
            <x-card class="mt-8" data-test="invoice-client">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-muted-foreground">Client</p>
                        <p class="break-words text-lg font-semibold">{{ $client->name }}</p>
                    </div>

                    <a href="{{ route('invoice.create') }}" class="btn btn-outlined" data-test="invoice-change-client">Change client</a>
                </div>
            </x-card>

            @if ($timeEntries->isEmpty())
                <div class="mt-6 space-y-4">
                    {{-- The time may have been invoiced in another tab: the reason is still shown. --}}
                    <x-form.error name="client_id" />
                    <x-form.error name="time_entries" />

                    <x-card class="py-12 text-center" data-test="invoice-no-time">
                        <x-heroicon-o-clock class="mx-auto size-10 text-primary" aria-hidden="true" />
                        <h2 class="mt-4 text-lg font-semibold">No time to invoice</h2>
                        <p class="mx-auto mt-2 max-w-sm text-muted-foreground">There is no billable time left for this client. Log time on one of their projects first.</p>
                        <a href="{{ route('project.index') }}" class="btn mt-6" data-test="invoice-projects-link">Go to projects</a>
                    </x-card>
                </div>
            @else
                @php
                    // Only the entries with an amount can be ticked (and counted in the totals).
                    $amounts = $timeEntries
                        ->mapWithKeys(fn ($timeEntry) => [$timeEntry->id => $timeEntry->billedAmount()])
                        ->reject(fn ($amount) => $amount === null);

                    // After an error, the ticked boxes stay ticked. A forged request can send anything: only known ids are kept.
                    $oldIds = (array) old('time_entries', []);
                    $selected = $amounts->keys()
                        ->map(fn ($id) => (string) $id)
                        ->filter(fn ($id) => in_array($id, $oldIds, true))
                        ->values();
                @endphp

                <form
                    method="POST"
                    action="{{ route('invoice.store') }}"
                    x-data="invoiceDraft(@js($amounts), @js($selected), @js($taxRate))"
                    class="mt-6 space-y-6"
                    data-test="invoice-form"
                >
                    @csrf
                    <input type="hidden" name="client_id" value="{{ $client->id }}">

                    <x-form.error name="client_id" />

                    <x-card>
                        <fieldset class="min-w-0">
                            <legend class="text-xl font-bold">Time to invoice</legend>

                            {{-- These two buttons need JavaScript: hidden without it (x-cloak). --}}
                            @if ($amounts->isNotEmpty())
                                <div class="mt-3 flex flex-wrap gap-2" x-cloak>
                                    <button type="button" class="btn btn-outlined" @click="selectAll()" data-test="invoice-select-all">Select all</button>
                                    <button type="button" class="btn btn-ghost" @click="clear()" data-test="invoice-clear">Clear</button>
                                </div>
                            @endif

                            <ul class="mt-3 divide-y divide-border">
                                @foreach ($timeEntries as $timeEntry)
                                    <x-invoice.time-choice :time-entry="$timeEntry" :checked="$selected->contains((string) $timeEntry->id)" />
                                @endforeach
                            </ul>
                        </fieldset>

                        <x-form.error name="time_entries" />
                    </x-card>

                    <x-card>
                        <div class="grid items-start gap-4 sm:grid-cols-2">
                            <x-form.field label="Issue date" name="issued_on" type="date" :value="$issuedOn" :max="$issuedOn" required />
                            <x-form.field label="Due date" name="due_on" type="date" :value="$dueOn" required />
                        </div>

                        {{-- Live preview of the totals, only with JavaScript: the server computes the real ones. --}}
                        <dl class="mt-6 space-y-2 border-t border-border pt-4" aria-live="polite" aria-atomic="true" x-cloak data-test="invoice-totals">
                            <x-invoice.total-row label="Subtotal" data-test="invoice-subtotal">
                                <span x-text="money(subtotal)"></span>
                            </x-invoice.total-row>

                            @if ($taxRate > 0)
                                <x-invoice.total-row :label="'HST ('.$taxRate.'%)'" data-test="invoice-tax">
                                    <span x-text="money(tax)"></span>
                                </x-invoice.total-row>
                            @endif

                            <x-invoice.total-row label="Total" class="text-xl font-bold" data-test="invoice-total">
                                <span x-text="money(total)"></span>
                            </x-invoice.total-row>
                        </dl>

                        <button type="submit" class="btn btn-block mt-6" data-test="invoice-submit">Create draft invoice</button>
                    </x-card>
                </form>
            @endif
        @endif
    </div>
</x-layout>
