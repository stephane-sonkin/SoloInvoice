{{-- Bouton clair / sombre. L'état vit sur <html class="dark"> ; l'événement `theme-changed` synchronise les boutons. --}}
<button
    type="button"
    x-data="{
        dark: document.documentElement.classList.contains('dark'),
        toggle() {
            this.dark = !this.dark;
            document.documentElement.classList.toggle('dark', this.dark);
            try {
                localStorage.setItem('theme', this.dark ? 'dark' : 'light');
            } catch (e) {}
            this.$dispatch('theme-changed', { dark: this.dark });
        },
    }"
    @click="toggle()"
    @theme-changed.window="dark = $event.detail.dark"
    aria-label="Activer le mode sombre"
    title="Activer le mode sombre"
    :aria-label="dark ? 'Activer le mode clair' : 'Activer le mode sombre'"
    :title="dark ? 'Activer le mode clair' : 'Activer le mode sombre'"
    {{ $attributes->class('inline-flex size-10 items-center justify-center rounded-full border border-border text-foreground hover:bg-primary-soft focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary') }}
>
    <x-heroicon-o-moon class="size-5 dark:hidden" aria-hidden="true" />
    <x-heroicon-o-sun class="hidden size-5 dark:block" aria-hidden="true" />
</button>
