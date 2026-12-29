<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CreateInvoice;
use App\Http\Requests\StoreInvoiceRequest;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(#[CurrentUser] User $user): View
    {
        return view('invoice.index', [
            'invoices' => $user->invoices()->with('client')->latest()->latest('id')->get(),
        ]);
    }

    /**
     * Show the form to create an invoice: first the choice of a client, then the time to bill.
     */
    public function create(Request $request, #[CurrentUser] User $user): View|RedirectResponse
    {
        if (blank($user->business_name)) {
            return $this->refuseWithoutBusinessName();
        }

        $slug = $request->query('client');

        // No client in the address (or ?client[]=x): the page only asks to choose one.
        $client = is_string($slug) ? $user->clients()->where('slug', $slug)->firstOrFail() : null;

        return view('invoice.create', [
            'clients' => $user->clients()->orderBy('name')->get(),
            'client' => $client,
            'timeEntries' => $client?->unbilledTimeEntries()
                ->with('project.user')
                ->orderBy('worked_on')
                ->orderBy('id')
                ->get() ?? collect(),
            'issuedOn' => today()->toDateString(),
            'dueOn' => today()->addDays($user->default_payment_days)->toDateString(),
            'taxRate' => Invoice::taxRateFor($user),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreInvoiceRequest $request, #[CurrentUser] User $user, CreateInvoice $createInvoice): RedirectResponse
    {
        if (blank($user->business_name)) {
            return $this->refuseWithoutBusinessName();
        }

        $invoice = $createInvoice->handle($request->validated(), $user);

        return to_route('invoice.show', $invoice)->with('success', 'Invoice created!');
    }

    /**
     * Display the specified resource.
     */
    public function show(Invoice $invoice): View
    {
        Gate::authorize('workWith', $invoice);

        return view('invoice.show', [
            'invoice' => $invoice->load(['user', 'client', 'lines']),
        ]);
    }

    private function refuseWithoutBusinessName(): RedirectResponse
    {
        return to_route('business.edit')->with('error', 'Add your business name before creating an invoice.');
    }
}
