<x-layout title="Sign up">
    <x-form title="Create your account" description="It only takes a few seconds to start invoicing.">
        <form action="{{ route('register.store') }}" method="POST" class="space-y-4" data-test="register-form">
            @csrf

            <x-form.field name="name" label="Name" autofocus />
            <x-form.field name="email" label="Email" type="email" />

            <div>
                <x-form.field name="password" label="Password" type="password" />
                <p class="mt-2 text-sm text-muted-foreground">At least 8 characters.</p>
            </div>

            <button type="submit" class="btn btn-block mt-2" data-test="register-submit">Create account</button>
        </form>

        <p class="mt-6 text-center text-sm text-muted-foreground">
            Already have an account?
            <a href="{{ route('login') }}" class="inline-block py-2 font-medium text-primary hover:underline" data-test="link-login">Log in</a>
        </p>
    </x-form>
</x-layout>
