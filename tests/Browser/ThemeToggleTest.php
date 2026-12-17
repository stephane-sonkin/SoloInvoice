<?php

declare(strict_types=1);

const EST_SOMBRE = "document.documentElement.classList.contains('dark')";
const THEME_STOCKE = "localStorage.getItem('theme')";

it('affiche le bouton juste avant « Se connecter » sur ordinateur et bascule entre sombre et clair à chaque clic', function (): void {
    $page = visit('/')->on()->desktop();

    $page->assertVisible('@theme-toggle')
        ->assertVisible('@nav-login')
        ->assertScript("document.querySelector('[data-test=\"theme-toggle\"]').nextElementSibling === document.querySelector('[data-test=\"nav-login\"]')")
        ->assertScript(EST_SOMBRE, false)
        ->click('@theme-toggle')
        ->assertScript(EST_SOMBRE, true)
        ->click('@theme-toggle')
        ->assertScript(EST_SOMBRE, false)
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();
});

it('mémorise le choix du mode sombre après un rechargement, même si le système est en mode clair', function (): void {
    $page = visit('/')->on()->desktop()->inLightMode();

    $page->assertScript(EST_SOMBRE, false)
        ->click('@theme-toggle')
        ->assertScript(THEME_STOCKE, 'dark')
        ->refresh()
        ->assertScript(EST_SOMBRE, true)
        ->assertScript(THEME_STOCKE, 'dark')
        ->assertAttribute('@theme-toggle', 'aria-label', 'Activer le mode clair')
        ->assertNoJavaScriptErrors();
});

it('mémorise le choix du mode clair après un rechargement, même si le système est en mode sombre', function (): void {
    $page = visit('/')->on()->desktop()->inDarkMode();

    $page->assertScript(EST_SOMBRE, true)
        ->click('@theme-toggle')
        ->assertScript(THEME_STOCKE, 'light')
        ->assertScript(EST_SOMBRE, false)
        ->refresh()
        ->assertScript(EST_SOMBRE, false)
        ->assertScript(THEME_STOCKE, 'light')
        ->assertAttribute('@theme-toggle', 'aria-label', 'Activer le mode sombre')
        ->assertNoJavaScriptErrors();
});

it('ouvre le site en mode sombre sans choix enregistré quand le système est en mode sombre', function (): void {
    $page = visit('/')->on()->desktop()->inDarkMode();

    $page->assertScript(THEME_STOCKE, null)
        ->assertScript(EST_SOMBRE, true)
        ->assertAttribute('@theme-toggle', 'aria-label', 'Activer le mode clair')
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();
});

it('ouvre le site en mode clair sans choix enregistré quand le système est en mode clair', function (): void {
    $page = visit('/')->on()->desktop()->inLightMode();

    $page->assertScript(THEME_STOCKE, null)
        ->assertScript(EST_SOMBRE, false)
        ->assertAttribute('@theme-toggle', 'aria-label', 'Activer le mode sombre')
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();
});

it('affiche le bouton mobile à gauche du menu sans ouvrir le menu et le bouton fonctionne', function (): void {
    $page = visit('/')->on()->mobile();

    $page->assertVisible('@theme-toggle-mobile')
        ->assertVisible('@nav-toggle')
        ->assertMissing('@nav-mobile')
        ->assertMissing('@theme-toggle')
        ->assertScript("document.querySelector('[data-test=\"nav-toggle\"]').previousElementSibling === document.querySelector('[data-test=\"theme-toggle-mobile\"]')")
        ->assertScript(EST_SOMBRE, false)
        ->click('@theme-toggle-mobile')
        ->assertScript(EST_SOMBRE, true)
        ->assertScript(THEME_STOCKE, 'dark')
        ->assertMissing('@nav-mobile')
        ->click('@theme-toggle-mobile')
        ->assertScript(EST_SOMBRE, false)
        ->assertScript(THEME_STOCKE, 'light')
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();
});

it('cache le bouton mobile sur ordinateur', function (): void {
    visit('/')->on()->desktop()->assertMissing('@theme-toggle-mobile');
});

it('synchronise le bouton mobile et le bouton ordinateur grâce à l\'événement theme-changed', function (): void {
    $page = visit('/')->on()->mobile();

    $page->click('@theme-toggle-mobile')
        ->assertScript("document.querySelector('[data-test=\"theme-toggle\"]').getAttribute('aria-label') === 'Activer le mode clair'")
        ->assertScript("document.querySelector('[data-test=\"theme-toggle\"]').getAttribute('title') === 'Activer le mode clair'");
});

it('change le libellé du bouton selon le mode, sans erreur JavaScript ni console', function (): void {
    $page = visit('/')->on()->desktop()->inLightMode();

    $page->assertAttribute('@theme-toggle', 'aria-label', 'Activer le mode sombre')
        ->assertAttribute('@theme-toggle', 'title', 'Activer le mode sombre')
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs()
        ->click('@theme-toggle')
        ->assertAttribute('@theme-toggle', 'aria-label', 'Activer le mode clair')
        ->assertAttribute('@theme-toggle', 'title', 'Activer le mode clair')
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs()
        ->click('@theme-toggle')
        ->assertAttribute('@theme-toggle', 'aria-label', 'Activer le mode sombre')
        ->assertAttribute('@theme-toggle', 'title', 'Activer le mode sombre');
});

it('ignore une valeur invalide dans localStorage et suit le système en mode sombre', function (): void {
    $page = visit('/')->on()->desktop()->inDarkMode();

    $page->script("localStorage.setItem('theme', 'n-importe-quoi')");

    $page->refresh()
        ->assertScript(THEME_STOCKE, 'n-importe-quoi')
        ->assertScript(EST_SOMBRE, true)
        ->assertAttribute('@theme-toggle', 'aria-label', 'Activer le mode clair')
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();
});

it('ignore une valeur invalide dans localStorage et suit le système en mode clair', function (): void {
    $page = visit('/')->on()->desktop()->inLightMode();

    $page->script("localStorage.setItem('theme', 'n-importe-quoi')");

    $page->refresh()
        ->assertScript(THEME_STOCKE, 'n-importe-quoi')
        ->assertScript(EST_SOMBRE, false)
        ->assertAttribute('@theme-toggle', 'aria-label', 'Activer le mode sombre')
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();
});

it('remplace une valeur invalide par un choix valide au premier clic', function (): void {
    $page = visit('/')->on()->desktop()->inLightMode();

    $page->script("localStorage.setItem('theme', 'n-importe-quoi')");

    $page->refresh()
        ->click('@theme-toggle')
        ->assertScript(EST_SOMBRE, true)
        ->assertScript(THEME_STOCKE, 'dark')
        ->assertNoJavaScriptErrors();
});
