<header x-data="{ open: false }" class="sticky top-0 z-40 border-b border-border bg-background/90 backdrop-blur" data-test="nav">
    <nav class="mx-auto flex h-16 max-w-6xl items-center justify-between px-6" aria-label="Navigation principale">
        <a href="{{ route('home') }}" aria-label="SoloInvoice, accueil" data-test="nav-logo">
            <x-logo class="text-xl" />
        </a>

        <div class="hidden items-center gap-x-8 md:flex">
            <a href="#fonctionnalites" class="text-sm font-medium text-muted-foreground hover:text-foreground">Fonctionnalités</a>
            <a href="#comment-ca-marche" class="text-sm font-medium text-muted-foreground hover:text-foreground">Comment ça marche</a>
        </div>

        <div class="hidden items-center gap-x-3 md:flex">
            <x-theme-toggle data-test="theme-toggle" />
            <a href="#fonctionnalites" class="btn btn-outlined" data-test="nav-login">Se connecter</a>
            <a href="#fonctionnalites" class="btn" data-test="nav-start">Commencer</a>
        </div>

        <div class="flex items-center gap-x-2 md:hidden">
            <x-theme-toggle data-test="theme-toggle-mobile" />

            <button
                type="button"
                class="rounded-lg p-2 text-foreground hover:bg-primary-soft focus-visible:outline-2 focus-visible:outline-primary"
                @click="open = !open"
                :aria-expanded="open.toString()"
                aria-controls="menu-mobile"
                aria-label="Ouvrir ou fermer le menu"
                data-test="nav-toggle"
            >
                <x-heroicon-o-bars-3 x-show="!open" class="size-6" aria-hidden="true" />
                <x-heroicon-o-x-mark x-show="open" x-cloak class="size-6" aria-hidden="true" />
            </button>
        </div>
    </nav>

    <div id="menu-mobile" x-show="open" x-cloak x-transition.opacity class="border-t border-border px-6 pb-6 pt-4 md:hidden" data-test="nav-mobile">
        <div class="flex flex-col gap-y-4">
            <a href="#fonctionnalites" @click="open = false" class="text-base font-medium">Fonctionnalités</a>
            <a href="#comment-ca-marche" @click="open = false" class="text-base font-medium">Comment ça marche</a>
            <a href="#fonctionnalites" @click="open = false" class="btn btn-outlined">Se connecter</a>
            <a href="#fonctionnalites" @click="open = false" class="btn">Commencer</a>
        </div>
    </div>
</header>
