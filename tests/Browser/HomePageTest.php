<?php

declare(strict_types=1);

it('shows the title, logo and description to a guest without JavaScript errors', function (): void {
    $page = visit('/');

    $page->assertTitle('Simple invoicing for freelancers and self-employed workers - SoloInvoice')
        ->assertSeeIn('@hero', 'Simple invoicing for freelancers and self-employed workers')
        ->assertSeeIn('@hero', 'SoloInvoice helps you manage your clients')
        ->assertSeeIn('@nav-logo', 'Solo')
        ->assertSeeIn('@nav-logo', 'Invoice')
        ->assertSeeIn('@nav-login', 'Log in')
        ->assertSeeIn('@nav-start', 'Get started')
        ->assertSeeIn('@start-free', 'Start for free')
        ->assertSeeIn('@footer', '© '.now()->year.' SoloInvoice')
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();
});

it('shows the four features', function (): void {
    $page = visit('/');

    $page->assertSeeIn('@features', 'Everything you need to get paid')
        ->assertSeeIn('@feature-clients', 'Clients and time tracking')
        ->assertSeeIn('@feature-invoices', 'PDF invoices by email')
        ->assertSeeIn('@feature-payment', 'Online payment')
        ->assertSeeIn('@feature-reminders', 'Automatic reminders')
        ->assertNoJavaScriptErrors();
});

it('shows the three steps of "How it works"', function (): void {
    $page = visit('/');

    $page->assertSeeIn('@how-it-works', 'How it works')
        ->assertSeeIn('@step-1', 'Add your client')
        ->assertSeeIn('@step-2', 'Track your time')
        ->assertSeeIn('@step-3', 'Send the invoice and get paid')
        ->assertSeeIn('@final-cta', 'Ready to get paid faster?')
        ->assertVisible('@final-cta-button')
        ->assertNoJavaScriptErrors();
});

it('scrolls to the features section with the "See features" button', function (): void {
    $page = visit('/');

    $page->click('@see-features')
        ->assertFragmentIs('features')
        ->assertVisible('@features')
        ->assertVisible('@feature-clients')
        ->assertNoJavaScriptErrors();
});

it('shows the invoice preview on a large screen only', function (): void {
    visit('/')->on()->desktop()->assertVisible('@invoice-preview');

    visit('/')->on()->mobile()->assertMissing('@invoice-preview');
});

it('displays on mobile without JavaScript errors and without the desktop links', function (): void {
    $page = visit('/')->on()->mobile();

    $page->assertSeeIn('@hero', 'Simple invoicing for freelancers and self-employed workers')
        ->assertVisible('@nav-toggle')
        ->assertMissing('@nav-login')
        ->assertMissing('@nav-start')
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();
});

it('collapses the menu on mobile and opens and closes it with the button', function (): void {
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

it('hides the mobile menu button on a large screen', function (): void {
    $page = visit('/')->on()->desktop();

    $page->assertMissing('@nav-toggle')
        ->assertMissing('@nav-mobile')
        ->assertVisible('@nav-login')
        ->assertVisible('@nav-start');
});

it('returns a 404 error for an address that does not exist', function (): void {
    $this->get('/page-that-does-not-exist')->assertNotFound();
});

it('rejects unexpected methods on the home page', function (): void {
    $this->post('/')->assertStatus(405);
});

it('places the page links right next to the logo on desktop, with "Log in" and "Get started" always visible', function (): void {
    $page = visit('/')->on()->desktop();

    $page->assertVisible('@nav-logo')
        ->assertVisible('@nav-links')
        ->assertSeeIn('@nav-links', 'Features')
        ->assertSeeIn('@nav-links', 'How it works')
        ->assertVisible('@nav-login')
        ->assertVisible('@nav-start')
        ->assertScript(<<<'JS'
(() => {
    const logo = document.querySelector('[data-test="nav-logo"]').getBoundingClientRect();
    const links = document.querySelector('[data-test="nav-links"]').getBoundingClientRect();
    const gap = links.left - logo.right;

    return gap >= 0 && gap < 60;
})()
JS, true)
        ->assertScript(<<<'JS'
(() => {
    const links = document.querySelector('[data-test="nav-links"]').getBoundingClientRect();
    const login = document.querySelector('[data-test="nav-login"]').getBoundingClientRect();

    return links.right < login.left;
})()
JS, true)
        ->assertNoJavaScriptErrors();
});

it('hides the page links in the header on mobile', function (): void {
    $page = visit('/')->on()->mobile();

    $page->assertMissing('@nav-links')
        ->assertVisible('@nav-logo')
        ->assertVisible('@nav-toggle')
        ->assertNoJavaScriptErrors();
});
