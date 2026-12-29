<header x-data="{ open: false }" class="sticky top-0 z-40 border-b border-border bg-background/90 backdrop-blur" data-test="nav">
    <nav class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-x-4 px-6" aria-label="Main navigation">
        {{-- Left side: the logo, then (for a guest) the page links right next to it. --}}
        <div class="flex items-center lg:gap-x-10">
            <a href="{{ route('home') }}" aria-label="SoloInvoice, home" data-test="nav-logo">
                <x-logo class="text-xl" />
            </a>

            @guest
                <div class="hidden items-center gap-x-4 whitespace-nowrap lg:flex lg:gap-x-8" data-test="nav-links">
                    <a href="{{ route('home') }}#features" class="text-sm font-medium text-muted-foreground hover:text-foreground">Features</a>
                    <a href="{{ route('home') }}#how-it-works" class="text-sm font-medium text-muted-foreground hover:text-foreground">How it works</a>
                </div>
            @endguest
        </div>

        {{-- Large screen --}}
        <div @class(['hidden items-center gap-x-2 whitespace-nowrap lg:flex xl:gap-x-3', 'nav-actions' => auth()->check(), 'lg:gap-x-3' => auth()->guest()])>
            <x-theme-toggle data-test="theme-toggle" />

            @guest
                {{-- "Get started" is green everywhere, except on the login page where "Log in" is green. --}}
                <x-layout.nav-link route="login" data-test="nav-login">Log in</x-layout.nav-link>
                <x-layout.nav-link route="register" :active="! request()->routeIs('login')" data-test="nav-start">Get started</x-layout.nav-link>
            @endguest

            @auth
                <x-layout.nav-link route="dashboard" data-test="nav-dashboard">Dashboard</x-layout.nav-link>
                <x-layout.nav-link route="client.index" :active="request()->routeIs('client.*')" data-test="nav-clients">Clients</x-layout.nav-link>
                <x-layout.nav-link route="project.index" :active="request()->routeIs('project.*')" data-test="nav-projects">Projects</x-layout.nav-link>
                <x-layout.nav-link route="invoice.index" :active="request()->routeIs('invoice.*')" data-test="nav-invoices">Invoices</x-layout.nav-link>
                <x-layout.nav-link route="business.edit" data-test="nav-business">My business</x-layout.nav-link>
                <x-layout.nav-link route="profile.edit" data-test="nav-profile">My profile</x-layout.nav-link>

                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-ghost" data-test="nav-logout">Log out</button>
                </form>
            @endauth
        </div>

        {{-- Small screen: theme button and menu button --}}
        <div class="flex items-center gap-x-2 lg:hidden">
            <x-theme-toggle data-test="theme-toggle-mobile" />

            <button
                type="button"
                class="grid size-11 place-items-center rounded-lg text-foreground hover:bg-primary-soft focus-visible:outline-2 focus-visible:outline-primary"
                @click="open = !open"
                :aria-expanded="open.toString()"
                aria-controls="mobile-menu"
                aria-label="Open or close the menu"
                data-test="nav-toggle"
            >
                <x-heroicon-o-bars-3 x-show="!open" class="size-6" aria-hidden="true" />
                <x-heroicon-o-x-mark x-show="open" x-cloak class="size-6" aria-hidden="true" />
            </button>
        </div>
    </nav>

    {{-- Small screen menu --}}
    <div id="mobile-menu" x-show="open" x-cloak class="border-t border-border px-6 pb-6 pt-4 lg:hidden" data-test="nav-mobile">
        <div class="flex flex-col gap-y-3">
            @guest
                <a href="{{ route('home') }}#features" @click="open = false" class="py-2 text-base font-medium">Features</a>
                <a href="{{ route('home') }}#how-it-works" @click="open = false" class="py-2 text-base font-medium">How it works</a>
                <x-layout.nav-link route="login" data-test="nav-login-mobile">Log in</x-layout.nav-link>
                <x-layout.nav-link route="register" :active="! request()->routeIs('login')" data-test="nav-start-mobile">Get started</x-layout.nav-link>
            @endguest

            @auth
                <x-layout.nav-link route="dashboard" data-test="nav-dashboard-mobile">Dashboard</x-layout.nav-link>
                <x-layout.nav-link route="client.index" :active="request()->routeIs('client.*')" data-test="nav-clients-mobile">Clients</x-layout.nav-link>
                <x-layout.nav-link route="project.index" :active="request()->routeIs('project.*')" data-test="nav-projects-mobile">Projects</x-layout.nav-link>
                <x-layout.nav-link route="invoice.index" :active="request()->routeIs('invoice.*')" data-test="nav-invoices-mobile">Invoices</x-layout.nav-link>
                <x-layout.nav-link route="business.edit" data-test="nav-business-mobile">My business</x-layout.nav-link>
                <x-layout.nav-link route="profile.edit" data-test="nav-profile-mobile">My profile</x-layout.nav-link>

                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-ghost w-full" data-test="nav-logout-mobile">Log out</button>
                </form>
            @endauth
        </div>
    </div>
</header>
