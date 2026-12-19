{{-- Light / dark button. The state lives on <html class="dark">; the `theme-changed` event keeps the buttons in sync.
     The logic is in resources/js/theme-toggle.js, the animations in resources/css/components/theme-toggle.css. --}}
<button
    type="button"
    x-data="themeToggle"
    @click="toggle()"
    @theme-changed.window="dark = $event.detail.dark"
    aria-label="Switch to dark mode"
    title="Switch to dark mode"
    :aria-label="label"
    :title="label"
    {{ $attributes->class('theme-toggle') }}
>
    {{-- Both icons are always there, stacked on top of each other: the .dark class decides which one is visible. --}}
    <x-heroicon-o-moon class="theme-toggle-icon theme-toggle-moon size-5" aria-hidden="true" />
    <x-heroicon-o-sun class="theme-toggle-icon theme-toggle-sun size-5" aria-hidden="true" />
</button>
