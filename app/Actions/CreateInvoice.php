<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Invoice;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateInvoice
{
    public const string UNAVAILABLE_TIME_MESSAGE = 'Some of the chosen time entries cannot be invoiced. Please check your selection.';

    /**
     * Create a draft invoice from logged time, from validated data.
     *
     * @param  array<string, mixed>  $attributes  client_id, time_entries (ids), issued_on, due_on
     *
     * @throws ValidationException When one of the time entries can no longer be invoiced.
     */
    public function handle(array $attributes, User $user): Invoice
    {
        $ids = array_values(array_unique(array_map(
            fn (mixed $id): int => is_numeric($id) ? (int) $id : 0,
            Arr::array($attributes, 'time_entries'),
        )));
        $issuedOn = Arr::string($attributes, 'issued_on');
        $dueOn = Arr::string($attributes, 'due_on');

        return DB::transaction(function () use ($attributes, $user, $ids, $issuedOn, $dueOn): Invoice {
            // Keep this as the first query. It locks the user's row until the invoice is saved:
            // a second request of the same user (double click, two tabs) waits here, so the same
            // number or the same hours are never taken twice.
            $owner = User::query()->lockForUpdate()->findOrFail($user->id);

            $client = $owner->clients()->whereKey($attributes['client_id'])->firstOrFail();

            // Read again now that the lock is held: the entries may have changed since the validation.
            $timeEntries = $client->invoiceableTimeEntries($ids);

            if ($ids === [] || $timeEntries->count() !== count($ids)) {
                throw ValidationException::withMessages(['time_entries' => self::UNAVAILABLE_TIME_MESSAGE]);
            }

            $totals = (new CalculateInvoiceTotals)->handle(
                $timeEntries->map(fn (TimeEntry $timeEntry): int => (int) $timeEntry->billedAmount())->all(),
                Invoice::taxRateFor($owner),
            );

            $invoice = $owner->invoices()->create([
                'client_id' => $client->id,
                'number' => (new NextInvoiceNumber)->handle($owner, $issuedOn),
                'issued_on' => $issuedOn,
                'due_on' => $dueOn,
                ...$totals,
            ]);

            foreach ($timeEntries as $index => $timeEntry) {
                // The values are copied: a later change of rate does not change the invoice.
                $line = $invoice->lines()->create([
                    'worked_on' => $timeEntry->worked_on,
                    'description' => $timeEntry->description,
                    'quantity' => $timeEntry->billedQuantity(),
                    // Never null here: entries without a rate were refused above.
                    'unit_price' => $timeEntry->project?->effectiveHourlyRate(),
                    'amount' => $timeEntry->billedAmount(),
                    'position' => $index + 1,
                ]);

                $timeEntry->update(['invoice_line_id' => $line->id]);
            }

            return $invoice;
        });
    }
}
