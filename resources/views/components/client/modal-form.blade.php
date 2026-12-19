@props(['client' => new App\Models\Client()])

{{-- One form to create and to edit a client. It opens on its own if the server found errors. --}}
@php
    $isEdit = $client->exists;
@endphp

<x-modal
    :name="$isEdit ? 'edit-client' : 'create-client'"
    :title="$isEdit ? 'Edit client' : 'New client'"
    :open="$errors->any()"
>
    <form
        method="POST"
        action="{{ $isEdit ? route('client.update', $client) : route('client.store') }}"
        class="space-y-4"
        data-test="client-form"
    >
        @csrf

        @if ($isEdit)
            @method('PATCH')
        @endif

        <x-form.field label="Name" name="name" :value="$client->name" required maxlength="255" autocomplete="off" />
        <x-form.field label="Email" name="email" type="email" :value="$client->email" required maxlength="255" autocomplete="off" />

        <div class="grid gap-4 sm:grid-cols-2">
            <x-form.field label="Company" name="company" :value="$client->company" maxlength="255" autocomplete="off" />
            <x-form.field label="Phone" name="phone" type="tel" :value="$client->phone" maxlength="30" autocomplete="off" />
        </div>

        <x-form.field label="Address" name="address" type="textarea" :value="$client->address" maxlength="500" />
        <x-form.field label="Notes" name="notes" type="textarea" :value="$client->notes" maxlength="2000" />

        <div class="flex flex-col-reverse gap-3 pt-2 sm:flex-row sm:justify-end">
            <button type="button" class="btn btn-outlined" @click="$dispatch('close-modal')" data-test="client-cancel">Cancel</button>
            <button type="submit" class="btn" data-test="client-submit">
                {{ $isEdit ? 'Save changes' : 'Create client' }}
            </button>
        </div>
    </form>
</x-modal>
