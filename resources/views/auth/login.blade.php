<x-layout title="Log in">
    <x-form title="Welcome back" description="Log in to get back to your clients and invoices.">
        <form action="{{ route('login.store') }}" method="POST" class="space-y-4" data-test="login-form">
            @csrf

            <x-form.field name="email" label="Email" type="email" autofocus />
            <x-form.field name="password" label="Password" type="password" />

            <button type="submit" class="btn btn-block mt-2" data-test="login-submit">Log in</button>
        </form>

        <p class="mt-6 text-center text-sm text-muted-foreground">
            Don't have an account yet?
            <a href="{{ route('register') }}" class="inline-block py-2 font-medium text-primary hover:underline" data-test="link-register">Create an account</a>
        </p>
    </x-form>
</x-layout>
