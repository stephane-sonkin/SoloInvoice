<?php

declare(strict_types=1);

namespace App\Http\Controllers;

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
    public function store(ClientRequest $request, #[CurrentUser] User $user): RedirectResponse
    {
        $user->clients()->create($request->validated());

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
    public function update(ClientRequest $request, Client $client): RedirectResponse
    {
        Gate::authorize('workWith', $client);

        $client->update($request->validated());

        return to_route('client.show', $client)->with('success', 'Client updated!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Client $client): RedirectResponse
    {
        Gate::authorize('workWith', $client);

        $client->delete();

        return to_route('client.index')->with('success', 'Client deleted!');
    }
}
