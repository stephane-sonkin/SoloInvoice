<x-layout title="Facturation simple pour travailleurs autonomes">
    {{-- En-tête --}}
    <section class="bg-linear-to-b from-primary-soft to-background" data-test="hero">
        <div class="mx-auto grid max-w-6xl items-center gap-12 px-6 py-16 md:py-24 lg:grid-cols-2">
            <div class="flex flex-col items-start gap-6">
                <p class="rounded-full bg-primary-soft px-3 py-1 text-sm font-medium text-primary ring-1 ring-primary/20">
                    Pour les freelances et travailleurs autonomes
                </p>
                <h1 class="text-4xl font-bold tracking-tight text-balance sm:text-5xl">
                    La facturation simple pour les travailleurs autonomes
                </h1>
                <p class="max-w-xl text-lg leading-relaxed text-muted-foreground">
                    SoloInvoice vous aide à gérer vos clients et votre temps, à envoyer des factures PDF par courriel et à être payé en ligne par carte, sans courir après vos retards de paiement.
                </p>
                <div class="flex flex-col gap-3 sm:flex-row">
                    <a href="#fonctionnalites" class="btn" data-test="commencer-gratuitement">Commencer gratuitement</a>
                    <a href="#fonctionnalites" class="btn btn-outlined" data-test="voir-fonctionnalites">Voir les fonctionnalités</a>
                </div>
            </div>

            {{-- Aperçu stylisé d'une facture --}}
            <div class="hidden lg:block" aria-hidden="true" data-test="apercu-facture">
                <div class="mx-auto max-w-md rotate-2 rounded-2xl border border-border bg-card p-8 shadow-xl">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-sm text-muted-foreground">Facture</p>
                            <p class="text-xl font-bold">#2026-014</p>
                        </div>
                        <span class="rounded-full bg-primary px-3 py-1 text-sm font-semibold text-primary-foreground">Payée</span>
                    </div>

                    <div class="mt-6 space-y-3 border-y border-border py-5 text-sm">
                        <div class="flex justify-between"><span>Conception de site web</span><span class="font-medium">1 200,00 $</span></div>
                        <div class="flex justify-between"><span>Rédaction de contenu</span><span class="font-medium">450,00 $</span></div>
                        <div class="flex justify-between"><span>Maintenance (3 h)</span><span class="font-medium">225,00 $</span></div>
                    </div>

                    <div class="mt-5 flex items-center justify-between">
                        <span class="text-sm text-muted-foreground">Total</span>
                        <span class="text-2xl font-bold text-primary">1 875,00 $</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Fonctionnalités --}}
    <section id="fonctionnalites" class="scroll-mt-16" data-test="fonctionnalites">
        <div class="mx-auto max-w-6xl px-6 py-16 md:py-24">
            <div class="mx-auto max-w-2xl text-center">
                <h2 class="text-3xl font-bold tracking-tight sm:text-4xl">Tout ce qu'il faut pour être payé</h2>
                <p class="mt-4 text-lg text-muted-foreground">Un seul outil pour suivre votre travail, facturer vos clients et encaisser.</p>
            </div>

            <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                <x-home.feature-card title="Clients et suivi du temps" data-test="feature-clients">
                    <x-slot:icon><x-heroicon-o-users class="size-6" aria-hidden="true" /></x-slot:icon>
                    Gardez vos clients et vos projets au même endroit, et notez chaque heure travaillée.
                </x-home.feature-card>

                <x-home.feature-card title="Factures PDF par courriel" data-test="feature-factures">
                    <x-slot:icon><x-heroicon-o-document-text class="size-6" aria-hidden="true" /></x-slot:icon>
                    Générez une facture professionnelle en PDF et envoyez-la à votre client en un clic.
                </x-home.feature-card>

                <x-home.feature-card title="Paiement en ligne" data-test="feature-paiement">
                    <x-slot:icon><x-heroicon-o-credit-card class="size-6" aria-hidden="true" /></x-slot:icon>
                    Vos clients paient leur facture par carte de crédit, de façon sécuritaire, grâce à Stripe.
                </x-home.feature-card>

                <x-home.feature-card title="Relances automatiques" data-test="feature-relances">
                    <x-slot:icon><x-heroicon-o-bell class="size-6" aria-hidden="true" /></x-slot:icon>
                    Les factures en retard sont rappelées automatiquement, sans que vous ayez à y penser.
                </x-home.feature-card>
            </div>
        </div>
    </section>

    {{-- Comment ça marche --}}
    <section id="comment-ca-marche" class="scroll-mt-16 bg-primary-soft" data-test="comment-ca-marche">
        <div class="mx-auto max-w-6xl px-6 py-16 md:py-24">
            <h2 class="text-center text-3xl font-bold tracking-tight sm:text-4xl">Comment ça marche</h2>

            <ol class="mt-12 grid gap-8 md:grid-cols-3">
                @foreach ([
                    ['Ajoutez votre client', 'Saisissez ses coordonnées une seule fois : elles serviront à toutes vos factures.'],
                    ['Notez votre temps', 'Inscrivez vos heures sur chaque projet, simplement.'],
                    ['Envoyez la facture et soyez payé', 'Votre client reçoit le PDF par courriel et paie en ligne. Nous le relançons au besoin.'],
                ] as $index => [$step, $description])
                    <li class="flex flex-col items-center gap-4 text-center" data-test="etape-{{ $index + 1 }}">
                        <span class="flex size-12 items-center justify-center rounded-full bg-primary text-xl font-bold text-primary-foreground">{{ $index + 1 }}</span>
                        <h3 class="text-lg font-semibold">{{ $step }}</h3>
                        <p class="max-w-xs text-sm leading-relaxed text-muted-foreground">{{ $description }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Appel final --}}
    <section class="bg-primary text-primary-foreground" data-test="appel-final">
        <div class="mx-auto flex max-w-4xl flex-col items-center gap-6 px-6 py-16 text-center md:py-20">
            <h2 class="text-3xl font-bold tracking-tight text-balance sm:text-4xl">Prêt à vous faire payer plus vite ?</h2>
            <p class="max-w-xl text-lg text-primary-foreground/90">Mettez fin aux factures oubliées et aux relances gênantes.</p>
            <a href="#fonctionnalites" class="btn btn-light" data-test="appel-final-bouton">Commencer gratuitement</a>
        </div>
    </section>
</x-layout>
