<x-layout title="Simple invoicing for freelancers and self-employed workers">
    {{-- Hero --}}
    <section class="bg-linear-to-b from-primary-soft to-background" data-test="hero">
        <div class="mx-auto grid max-w-6xl items-center gap-12 px-6 py-16 md:py-24 lg:grid-cols-2">
            <div class="flex flex-col items-start gap-6">
                <p class="rounded-full bg-primary-soft px-3 py-1 text-sm font-medium text-primary ring-1 ring-primary/20">
                    For freelancers and self-employed workers
                </p>
                <h1 class="text-4xl font-bold tracking-tight text-balance sm:text-5xl">
                    Simple invoicing for freelancers and self-employed workers
                </h1>
                <p class="max-w-xl text-lg leading-relaxed text-muted-foreground">
                    SoloInvoice helps you manage your clients and your time, email PDF invoices, and get paid online by card, without chasing late payments.
                </p>
                <div class="flex flex-col gap-3 sm:flex-row">
                    <a href="{{ route('register') }}" class="btn" data-test="start-free">Start for free</a>
                    <a href="#features" class="btn btn-outlined" data-test="see-features">See features</a>
                </div>
            </div>

            {{-- Stylized invoice preview --}}
            <div class="hidden lg:block" aria-hidden="true" data-test="invoice-preview">
                <div class="mx-auto max-w-md rotate-2 rounded-2xl border border-border bg-card p-8 shadow-xl">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-sm text-muted-foreground">Invoice</p>
                            <p class="text-xl font-bold">#2026-014</p>
                        </div>
                        <span class="rounded-full bg-primary px-3 py-1 text-sm font-semibold text-primary-foreground">Paid</span>
                    </div>

                    <div class="mt-6 space-y-3 border-y border-border py-5 text-sm">
                        <div class="flex justify-between"><span>Website design</span><span class="font-medium">$1,200.00</span></div>
                        <div class="flex justify-between"><span>Content writing</span><span class="font-medium">$450.00</span></div>
                        <div class="flex justify-between"><span>Maintenance (3 h)</span><span class="font-medium">$225.00</span></div>
                    </div>

                    <div class="mt-5 flex items-center justify-between">
                        <span class="text-sm text-muted-foreground">Total</span>
                        <span class="text-2xl font-bold text-primary">$1,875.00</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Features --}}
    <section id="features" class="scroll-mt-16" data-test="features">
        <div class="mx-auto max-w-6xl px-6 py-16 md:py-24">
            <div class="mx-auto max-w-2xl text-center">
                <h2 class="text-3xl font-bold tracking-tight sm:text-4xl">Everything you need to get paid</h2>
                <p class="mt-4 text-lg text-muted-foreground">One tool to track your work, bill your clients, and collect payment.</p>
            </div>

            <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                <x-home.feature-card title="Clients and time tracking" data-test="feature-clients">
                    <x-slot:icon><x-heroicon-o-users class="size-6" aria-hidden="true" /></x-slot:icon>
                    Keep your clients and projects in one place, and log every hour you work.
                </x-home.feature-card>

                <x-home.feature-card title="PDF invoices by email" data-test="feature-invoices">
                    <x-slot:icon><x-heroicon-o-document-text class="size-6" aria-hidden="true" /></x-slot:icon>
                    Create a professional PDF invoice and send it to your client in one click.
                </x-home.feature-card>

                <x-home.feature-card title="Online payment" data-test="feature-payment">
                    <x-slot:icon><x-heroicon-o-credit-card class="size-6" aria-hidden="true" /></x-slot:icon>
                    Your clients pay their invoice by credit card, securely, through Stripe.
                </x-home.feature-card>

                <x-home.feature-card title="Automatic reminders" data-test="feature-reminders">
                    <x-slot:icon><x-heroicon-o-bell class="size-6" aria-hidden="true" /></x-slot:icon>
                    Overdue invoices are followed up automatically, so you don't have to think about it.
                </x-home.feature-card>
            </div>
        </div>
    </section>

    {{-- How it works --}}
    <section id="how-it-works" class="scroll-mt-16 bg-primary-soft" data-test="how-it-works">
        <div class="mx-auto max-w-6xl px-6 py-16 md:py-24">
            <h2 class="text-center text-3xl font-bold tracking-tight sm:text-4xl">How it works</h2>

            <ol class="mt-12 grid gap-8 md:grid-cols-3">
                @foreach ([
                    ['Add your client', 'Enter their details once and use them on all your invoices.'],
                    ['Track your time', 'Log your hours on each project, simply.'],
                    ['Send the invoice and get paid', 'Your client gets the PDF by email and pays online. We send reminders when needed.'],
                ] as $index => [$step, $description])
                    <li class="flex flex-col items-center gap-4 text-center" data-test="step-{{ $index + 1 }}">
                        <span class="flex size-12 items-center justify-center rounded-full bg-primary text-xl font-bold text-primary-foreground">{{ $index + 1 }}</span>
                        <h3 class="text-lg font-semibold">{{ $step }}</h3>
                        <p class="max-w-xs text-sm leading-relaxed text-muted-foreground">{{ $description }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Final call to action --}}
    <section class="bg-primary text-primary-foreground" data-test="final-cta">
        <div class="mx-auto flex max-w-4xl flex-col items-center gap-6 px-6 py-16 text-center md:py-20">
            <h2 class="text-3xl font-bold tracking-tight text-balance sm:text-4xl">Ready to get paid faster?</h2>
            <p class="max-w-xl text-lg text-primary-foreground/90">Say goodbye to forgotten invoices and awkward follow-ups.</p>
            <a href="{{ route('register') }}" class="btn btn-light" data-test="final-cta-button">Start for free</a>
        </div>
    </section>
</x-layout>
