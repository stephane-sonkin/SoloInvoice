<x-layout title="My profile">
    <x-form title="My profile" description="Update your account details.">
        <form action="{{ route('profile.update') }}" method="POST" class="space-y-4" data-test="profile-form">
            @csrf
            @method('PATCH')

            <x-form.field name="name" label="Name" :value="$user->name" />
            <x-form.field name="email" label="Email" type="email" :value="$user->email" />

            <div>
                <x-form.field name="password" label="New password" type="password" />
                <p class="mt-2 text-sm text-muted-foreground">Leave blank to keep your current password.</p>
            </div>

            <button type="submit" class="btn btn-block mt-2" data-test="profile-submit">Save changes</button>
        </form>
    </x-form>
</x-layout>
