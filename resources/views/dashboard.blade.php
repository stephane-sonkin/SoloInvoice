<x-layout title="Dashboard">
    <div class="mx-auto max-w-6xl px-6 py-10 md:py-16" data-test="dashboard">
        <h1 class="text-3xl font-bold tracking-tight sm:text-4xl" data-test="dashboard-greeting">
            Hello, {{ auth()->user()->name }}
        </h1>
        <p class="mt-2 text-lg text-muted-foreground">Welcome to SoloInvoice. Your workspace is ready.</p>

    </div>
</x-layout>
