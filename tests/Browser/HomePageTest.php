<?php

declare(strict_types=1);

it('affiche le titre, le logo et la description à un visiteur non connecté, sans erreur JavaScript', function (): void {
    $page = visit('/');

    $page->assertTitle('Facturation simple pour travailleurs autonomes - SoloInvoice')
        ->assertSeeIn('@hero', 'La facturation simple pour les travailleurs autonomes')
        ->assertSeeIn('@hero', 'SoloInvoice vous aide à gérer vos clients')
        ->assertSeeIn('@nav-logo', 'Solo')
        ->assertSeeIn('@nav-logo', 'Invoice')
        ->assertSeeIn('@nav-login', 'Se connecter')
        ->assertSeeIn('@nav-start', 'Commencer')
        ->assertSeeIn('@commencer-gratuitement', 'Commencer gratuitement')
        ->assertSeeIn('@footer', '© '.now()->year.' SoloInvoice')
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();
});

it('affiche les quatre fonctionnalités', function (): void {
    $page = visit('/');

    $page->assertSeeIn('@fonctionnalites', 'Tout ce qu\'il faut pour être payé')
        ->assertSeeIn('@feature-clients', 'Clients et suivi du temps')
        ->assertSeeIn('@feature-factures', 'Factures PDF par courriel')
        ->assertSeeIn('@feature-paiement', 'Paiement en ligne')
        ->assertSeeIn('@feature-relances', 'Relances automatiques')
        ->assertNoJavaScriptErrors();
});

it('affiche les trois étapes de « Comment ça marche »', function (): void {
    $page = visit('/');

    $page->assertSeeIn('@comment-ca-marche', 'Comment ça marche')
        ->assertSeeIn('@etape-1', 'Ajoutez votre client')
        ->assertSeeIn('@etape-2', 'Notez votre temps')
        ->assertSeeIn('@etape-3', 'Envoyez la facture et soyez payé')
        ->assertSeeIn('@appel-final', 'Prêt à vous faire payer plus vite ?')
        ->assertVisible('@appel-final-bouton')
        ->assertNoJavaScriptErrors();
});

it('mène à la section des fonctionnalités avec le bouton « Voir les fonctionnalités »', function (): void {
    $page = visit('/');

    $page->click('@voir-fonctionnalites')
        ->assertFragmentIs('fonctionnalites')
        ->assertVisible('@fonctionnalites')
        ->assertVisible('@feature-clients')
        ->assertNoJavaScriptErrors();
});

it('affiche l\'aperçu de facture sur un grand écran seulement', function (): void {
    visit('/')->on()->desktop()->assertVisible('@apercu-facture');

    visit('/')->on()->mobile()->assertMissing('@apercu-facture');
});

it('s\'affiche sur mobile sans erreur JavaScript et sans les liens du bureau', function (): void {
    $page = visit('/')->on()->mobile();

    $page->assertSeeIn('@hero', 'La facturation simple pour les travailleurs autonomes')
        ->assertVisible('@nav-toggle')
        ->assertMissing('@nav-login')
        ->assertMissing('@nav-start')
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();
});

it('replie le menu sur mobile et l\'ouvre puis le ferme avec le bouton', function (): void {
    $page = visit('/')->on()->mobile();

    $page->assertMissing('@nav-mobile')
        ->click('@nav-toggle')
        ->assertVisible('@nav-mobile')
        ->assertAttribute('@nav-toggle', 'aria-expanded', 'true')
        ->click('@nav-toggle')
        ->assertMissing('@nav-mobile')
        ->assertAttribute('@nav-toggle', 'aria-expanded', 'false')
        ->assertNoJavaScriptErrors();
});

it('cache le bouton du menu mobile sur un grand écran', function (): void {
    $page = visit('/')->on()->desktop();

    $page->assertMissing('@nav-toggle')
        ->assertMissing('@nav-mobile')
        ->assertVisible('@nav-login')
        ->assertVisible('@nav-start');
});

it('renvoie une erreur 404 pour une adresse qui n\'existe pas', function (): void {
    $this->get('/page-inexistante')->assertNotFound();
});

it('refuse les méthodes non prévues sur la page d\'accueil', function (): void {
    $this->post('/')->assertStatus(405);
});
