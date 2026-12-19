<x-layout title="Dashboard">
    <div class="mx-auto max-w-6xl px-6 py-10 md:py-16" data-test="dashboard">
        <h1 class="text-3xl font-bold tracking-tight sm:text-4xl" data-test="dashboard-greeting">
            Hello, {{ auth()->user()->name }}
        </h1>
        <p class="mt-2 text-lg text-muted-foreground">Welcome to SoloInvoice. Your workspace is ready.</p>

        {{-- Shown until the business name is filled in. --}}
        @if (! auth()->user()->business_name)
            <x-card class="mt-10 max-w-2xl" data-test="profile-invitation">
                <h2 class="text-lg font-semibold">Complete your business profile</h2>
                <p class="mt-2 text-muted-foreground">
                    Your business name, address, taxes, and hourly rate will appear on each of your invoices.
                </p>
                <a href="{{ route('business.edit') }}" class="btn mt-5" data-test="dashboard-business-link">Complete my business profile</a>
            </x-card>
        @endif
    </div>
</x-layout>
