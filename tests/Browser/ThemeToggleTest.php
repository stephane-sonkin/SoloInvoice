<?php

declare(strict_types=1);

const IS_DARK = "document.documentElement.classList.contains('dark')";
const STORED_THEME = "localStorage.getItem('theme')";

it('shows the button right before "Log in" on desktop and switches between dark and light on each click', function (): void {
    $page = visit('/')->on()->desktop();

    $page->assertVisible('@theme-toggle')
        ->assertVisible('@nav-login')
        ->assertScript("document.querySelector('[data-test=\"theme-toggle\"]').nextElementSibling === document.querySelector('[data-test=\"nav-login\"]')")
        ->assertScript(IS_DARK, false)
        ->click('@theme-toggle')
        ->assertScript(IS_DARK, true)
        ->click('@theme-toggle')
        ->assertScript(IS_DARK, false)
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();
});

it('remembers the dark mode choice after a reload, even if the system is in light mode', function (): void {
    $page = visit('/')->on()->desktop()->inLightMode();

    $page->assertScript(IS_DARK, false)
        ->click('@theme-toggle')
        ->assertScript(STORED_THEME, 'dark')
        ->refresh()
        ->assertScript(IS_DARK, true)
        ->assertScript(STORED_THEME, 'dark')
        ->assertAttribute('@theme-toggle', 'aria-label', 'Switch to light mode')
        ->assertNoJavaScriptErrors();
});

it('remembers the light mode choice after a reload, even if the system is in dark mode', function (): void {
    $page = visit('/')->on()->desktop()->inDarkMode();

    $page->assertScript(IS_DARK, true)
        ->click('@theme-toggle')
        ->assertScript(STORED_THEME, 'light')
        ->assertScript(IS_DARK, false)
        ->refresh()
        ->assertScript(IS_DARK, false)
        ->assertScript(STORED_THEME, 'light')
        ->assertAttribute('@theme-toggle', 'aria-label', 'Switch to dark mode')
        ->assertNoJavaScriptErrors();
});

it('opens the site in dark mode with no saved choice when the system is in dark mode', function (): void {
    $page = visit('/')->on()->desktop()->inDarkMode();

    $page->assertScript(STORED_THEME, null)
        ->assertScript(IS_DARK, true)
        ->assertAttribute('@theme-toggle', 'aria-label', 'Switch to light mode')
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();
});

it('opens the site in light mode with no saved choice when the system is in light mode', function (): void {
    $page = visit('/')->on()->desktop()->inLightMode();

    $page->assertScript(STORED_THEME, null)
        ->assertScript(IS_DARK, false)
        ->assertAttribute('@theme-toggle', 'aria-label', 'Switch to dark mode')
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();
});

it('shows the mobile button on the left of the menu without opening the menu, and the button works', function (): void {
    $page = visit('/')->on()->mobile();

    $page->assertVisible('@theme-toggle-mobile')
        ->assertVisible('@nav-toggle')
        ->assertMissing('@nav-mobile')
        ->assertMissing('@theme-toggle')
        ->assertScript("document.querySelector('[data-test=\"nav-toggle\"]').previousElementSibling === document.querySelector('[data-test=\"theme-toggle-mobile\"]')")
        ->assertScript(IS_DARK, false)
        ->click('@theme-toggle-mobile')
        ->assertScript(IS_DARK, true)
        ->assertScript(STORED_THEME, 'dark')
        ->assertMissing('@nav-mobile')
        ->click('@theme-toggle-mobile')
        ->assertScript(IS_DARK, false)
        ->assertScript(STORED_THEME, 'light')
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();
});

it('hides the mobile button on desktop', function (): void {
    visit('/')->on()->desktop()->assertMissing('@theme-toggle-mobile');
});

it('keeps the mobile and desktop buttons in sync through the theme-changed event', function (): void {
    $page = visit('/')->on()->mobile();

    $page->click('@theme-toggle-mobile')
        ->assertScript("document.querySelector('[data-test=\"theme-toggle\"]').getAttribute('aria-label') === 'Switch to light mode'")
        ->assertScript("document.querySelector('[data-test=\"theme-toggle\"]').getAttribute('title') === 'Switch to light mode'");
});

it('changes the button label according to the mode, without JavaScript errors or console logs', function (): void {
    $page = visit('/')->on()->desktop()->inLightMode();

    $page->assertAttribute('@theme-toggle', 'aria-label', 'Switch to dark mode')
        ->assertAttribute('@theme-toggle', 'title', 'Switch to dark mode')
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs()
        ->click('@theme-toggle')
        ->assertAttribute('@theme-toggle', 'aria-label', 'Switch to light mode')
        ->assertAttribute('@theme-toggle', 'title', 'Switch to light mode')
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs()
        ->click('@theme-toggle')
        ->assertAttribute('@theme-toggle', 'aria-label', 'Switch to dark mode')
        ->assertAttribute('@theme-toggle', 'title', 'Switch to dark mode');
});

it('ignores an invalid localStorage value and follows the system in dark mode', function (): void {
    $page = visit('/')->on()->desktop()->inDarkMode();

    $page->script("localStorage.setItem('theme', 'anything-goes')");

    $page->refresh()
        ->assertScript(STORED_THEME, 'anything-goes')
        ->assertScript(IS_DARK, true)
        ->assertAttribute('@theme-toggle', 'aria-label', 'Switch to light mode')
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();
});

it('ignores an invalid localStorage value and follows the system in light mode', function (): void {
    $page = visit('/')->on()->desktop()->inLightMode();

    $page->script("localStorage.setItem('theme', 'anything-goes')");

    $page->refresh()
        ->assertScript(STORED_THEME, 'anything-goes')
        ->assertScript(IS_DARK, false)
        ->assertAttribute('@theme-toggle', 'aria-label', 'Switch to dark mode')
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();
});

it('replaces an invalid value with a valid choice on the first click', function (): void {
    $page = visit('/')->on()->desktop()->inLightMode();

    $page->script("localStorage.setItem('theme', 'anything-goes')");

    $page->refresh()
        ->click('@theme-toggle')
        ->assertScript(IS_DARK, true)
        ->assertScript(STORED_THEME, 'dark')
        ->assertNoJavaScriptErrors();
});

// ---------- Theme change animation (View Transition) ----------

const THEME_BUTTON = "document.querySelector('[data-test=\"theme-toggle\"]')";
const THEME_SWITCHING = "document.documentElement.classList.contains('theme-switching')";

/**
 * Spies on document.startViewTransition: counts the calls and records whether `theme-switching` was already set.
 */
const VIEW_TRANSITION_SPY = <<<'JS'
(() => {
    window.__vt = { calls: 0, classAlreadySet: [] };
    const original = document.startViewTransition.bind(document);
    document.startViewTransition = (callback) => {
        window.__vt.calls++;
        window.__vt.classAlreadySet.push(document.documentElement.classList.contains('theme-switching'));
        return original(callback);
    };
    return true;
})()
JS;

/**
 * Clicks the button `$times` times in the same JavaScript script (really fast clicks).
 */
function clickFast(int $times): string
{
    return '(() => { const button = '.THEME_BUTTON."; for (let i = 0; i < {$times}; i++) { button.click(); } return true; })()";
}

/**
 * Computed opacity of an icon of the desktop button ("1" = visible, "0" = hidden).
 */
function iconOpacity(string $icon): string
{
    return "getComputedStyle(document.querySelector('[data-test=\"theme-toggle\"] .theme-toggle-{$icon}')).opacity";
}

/**
 * Checks that the dark class, label, localStorage and visible icon all agree, once the transition is over.
 */
function assertThemeIsConsistent(mixed $page, bool $dark): void
{
    $page->assertScript('!'.THEME_SWITCHING, true)
        ->assertScript(IS_DARK, $dark)
        ->assertScript(STORED_THEME, $dark ? 'dark' : 'light')
        ->assertAttribute('@theme-toggle', 'aria-label', $dark ? 'Switch to light mode' : 'Switch to dark mode')
        ->assertAttribute('@theme-toggle', 'title', $dark ? 'Switch to light mode' : 'Switch to dark mode')
        ->assertScript(iconOpacity('sun'), $dark ? '1' : '0')
        ->assertScript(iconOpacity('moon'), $dark ? '0' : '1');
}

it('starts a single View Transition on click, changes the theme, saves it and removes theme-switching at the end', function (): void {
    $page = visit('/')->on()->desktop()->inLightMode();

    $page->assertScript(IS_DARK, false)
        ->assertScript(iconOpacity('sun'), '0')
        ->assertScript('getComputedStyle(document.querySelector(\'[data-test="theme-toggle"] .theme-toggle-sun\')).filter !== \'none\'', true);

    $page->script(VIEW_TRANSITION_SPY);

    $page->click('@theme-toggle')
        ->assertScript('window.__vt.calls === 1', true)
        ->assertScript('window.__vt.classAlreadySet[0] === true', true)
        ->assertScript(IS_DARK, true)
        ->assertScript(STORED_THEME, 'dark');

    assertThemeIsConsistent($page, true);

    $page->assertScript('window.__vt.calls === 1', true)
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();
});

it('sets --theme-x and --theme-y at the centre of the button before starting the transition', function (): void {
    $page = visit('/')->on()->desktop()->inLightMode();

    $page->click('@theme-toggle');

    assertThemeIsConsistent($page, true);

    $page->assertScript(<<<'JS'
(() => {
    const rect = document.querySelector('[data-test="theme-toggle"]').getBoundingClientRect();
    const style = document.documentElement.style;
    return Math.abs(parseFloat(style.getPropertyValue('--theme-x')) - (rect.left + rect.width / 2)) < 1
        && Math.abs(parseFloat(style.getPropertyValue('--theme-y')) - (rect.top + rect.height / 2)) < 1
        && parseFloat(style.getPropertyValue('--theme-radius')) > 0;
})()
JS, true)
        ->assertNoJavaScriptErrors();
});

it('sets --theme-x and --theme-y at the centre of the mobile button', function (): void {
    $page = visit('/')->on()->mobile()->inLightMode();

    $page->click('@theme-toggle-mobile')
        ->assertScript(IS_DARK, true)
        ->assertScript('!'.THEME_SWITCHING, true)
        ->assertScript(<<<'JS'
(() => {
    const rect = document.querySelector('[data-test="theme-toggle-mobile"]').getBoundingClientRect();
    const style = document.documentElement.style;
    return Math.abs(parseFloat(style.getPropertyValue('--theme-x')) - (rect.left + rect.width / 2)) < 1
        && Math.abs(parseFloat(style.getPropertyValue('--theme-y')) - (rect.top + rect.height / 2)) < 1;
})()
JS, true)
        ->assertNoJavaScriptErrors();
});

it('stays consistent after an even number of very fast clicks', function (int $clicks): void {
    $page = visit('/')->on()->desktop()->inLightMode();

    $page->assertScript(IS_DARK, false);
    $page->script(clickFast($clicks));

    assertThemeIsConsistent($page, false);

    $page->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();
})->with([2, 4]);

it('stays consistent after an odd number of very fast clicks', function (int $clicks): void {
    $page = visit('/')->on()->desktop()->inLightMode();

    $page->assertScript(IS_DARK, false);
    $page->script(clickFast($clicks));

    assertThemeIsConsistent($page, true);

    $page->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();
})->with([3, 5]);

it('stays consistent after fast clicks starting from dark mode', function (): void {
    $page = visit('/')->on()->desktop()->inDarkMode();

    $page->assertScript(IS_DARK, true);
    $page->script(clickFast(3));

    assertThemeIsConsistent($page, false);

    $page->assertNoJavaScriptErrors();
});

it('keeps both buttons in sync after fast clicks on mobile', function (): void {
    $page = visit('/')->on()->mobile()->inLightMode();

    $page->script("(() => { const b = document.querySelector('[data-test=\"theme-toggle-mobile\"]'); b.click(); b.click(); b.click(); return true; })()");

    $page->assertScript('!'.THEME_SWITCHING, true)
        ->assertScript(IS_DARK, true)
        ->assertScript(STORED_THEME, 'dark')
        ->assertAttribute('@theme-toggle-mobile', 'aria-label', 'Switch to light mode')
        ->assertScript("document.querySelector('[data-test=\"theme-toggle\"]').getAttribute('aria-label') === 'Switch to light mode'", true)
        ->assertNoJavaScriptErrors();
});

it('does not call startViewTransition when animations are reduced, and still changes the theme', function (): void {
    $page = visit('/', ['reducedMotion' => 'reduce'])->on()->desktop()->inLightMode();

    $page->assertScript("window.matchMedia('(prefers-reduced-motion: reduce)').matches", true)
        ->assertScript(IS_DARK, false);

    $page->script(VIEW_TRANSITION_SPY);

    $page->click('@theme-toggle')
        ->assertScript(IS_DARK, true)
        ->assertScript(STORED_THEME, 'dark')
        ->assertScript('window.__vt.calls === 0', true)
        ->assertScript('!'.THEME_SWITCHING, true)
        ->assertAttribute('@theme-toggle', 'aria-label', 'Switch to light mode');

    $page->assertScript(iconOpacity('sun'), '1')
        ->assertScript(iconOpacity('moon'), '0')
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();
});

it('removes rotation, scale and blur from the icons when animations are reduced', function (): void {
    $page = visit('/', ['reducedMotion' => 'reduce'])->on()->desktop()->inLightMode();

    $page->assertScript("window.matchMedia('(prefers-reduced-motion: reduce)').matches", true);

    // "blur(0px)" (icon visible in dark mode) means "no blur": only a real blur must fail.
    $hasNoEffect = static fn (string $icon): string => <<<JS
(() => {
    const style = getComputedStyle(document.querySelector('[data-test="theme-toggle"] .theme-toggle-{$icon}'));
    return style.transform === 'none' && ['none', 'blur(0px)'].includes(style.filter);
})()
JS;

    $page->assertScript($hasNoEffect('sun'), true)
        ->assertScript($hasNoEffect('moon'), true)
        ->click('@theme-toggle')
        ->assertScript(IS_DARK, true)
        ->assertScript($hasNoEffect('sun'), true)
        ->assertScript($hasNoEffect('moon'), true)
        ->assertNoJavaScriptErrors();
});

it('changes and saves the theme even if the View Transition API is missing', function (): void {
    $page = visit('/')->on()->desktop()->inLightMode();

    $page->script('document.startViewTransition = undefined');

    $page->assertScript("typeof document.startViewTransition === 'undefined'", true)
        ->click('@theme-toggle')
        ->assertScript(IS_DARK, true)
        ->assertScript(STORED_THEME, 'dark')
        ->assertAttribute('@theme-toggle', 'aria-label', 'Switch to light mode')
        ->assertScript('!'.THEME_SWITCHING, true)
        ->click('@theme-toggle')
        ->assertScript(IS_DARK, false)
        ->assertScript(STORED_THEME, 'light')
        ->assertScript('!'.THEME_SWITCHING, true)
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();
});

it('removes theme-switching and still changes the theme if startViewTransition throws an exception', function (): void {
    $page = visit('/')->on()->desktop()->inLightMode();

    $page->script("(() => { document.startViewTransition = () => { throw new Error('transition unavailable'); }; return true; })()");

    $page->click('@theme-toggle')
        ->assertScript(IS_DARK, true)
        ->assertScript(STORED_THEME, 'dark')
        ->assertScript('!'.THEME_SWITCHING, true)
        ->assertNoJavaScriptErrors();
});

it('changes the theme even if localStorage is unavailable', function (): void {
    $page = visit('/')->on()->desktop()->inLightMode();

    $page->script("(() => { Storage.prototype.setItem = () => { throw new Error('storage full'); }; return true; })()");

    $page->click('@theme-toggle')
        ->assertScript(IS_DARK, true)
        ->assertAttribute('@theme-toggle', 'aria-label', 'Switch to light mode')
        ->assertScript('!'.THEME_SWITCHING, true)
        ->assertNoJavaScriptErrors();
});
