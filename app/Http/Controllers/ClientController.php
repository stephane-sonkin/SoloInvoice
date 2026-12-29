<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\GenerateClientSlug;
use App\Http\Requests\ClientRequest;
use App\Models\Client;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ClientController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(#[CurrentUser] User $user): View
    {
        return view('client.index', [
            'clients' => $user->clients()->latest()->get(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ClientRequest $request, #[CurrentUser] User $user, GenerateClientSlug $generateSlug): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = $generateSlug->handle($user, $request->string('name')->toString());

        $user->clients()->create($data);

        return to_route('client.index')->with('success', 'Client created!');
    }

    /**
     * Display the specified resource.
     */
    public function show(Client $client): View
    {
        Gate::authorize('workWith', $client);

        return view('client.show', [
            'client' => $client,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(ClientRequest $request, Client $client, #[CurrentUser] User $user, GenerateClientSlug $generateSlug): RedirectResponse
    {
        Gate::authorize('workWith', $client);

        $data = $request->validated();

        // The address only changes when the name changes.
        $name = $request->string('name')->toString();

        if ($name !== $client->name) {
            $data['slug'] = $generateSlug->handle($user, $name, $client);
        }

        $client->update($data);

        return to_route('client.show', $client)->with('success', 'Client updated!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Client $client): RedirectResponse
    {
        Gate::authorize('workWith', $client);

        // A client with projects cannot be deleted: its projects need it.
        if ($client->projects()->exists()) {
            return to_route('client.show', $client)->with('error', 'This client has projects and cannot be deleted.');
        }

        // The invoices are kept for the accounting, even when the client has no project left.
        if ($client->invoices()->exists()) {
            return to_route('client.show', $client)->with('error', 'This client has invoices and cannot be deleted.');
        }

        $client->delete();

        return to_route('client.index')->with('success', 'Client deleted!');
    }
}
