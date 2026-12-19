<header x-data="{ open: false }" class="sticky top-0 z-40 border-b border-border bg-background/90 backdrop-blur" data-test="nav">
    <nav class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-x-4 px-6" aria-label="Main navigation">
        {{-- Left side: the logo, then (for a guest) the page links right next to it. --}}
        <div class="flex items-center md:gap-x-5 lg:gap-x-10">
            <a href="{{ route('home') }}" aria-label="SoloInvoice, home" data-test="nav-logo">
                <x-logo class="text-xl" />
            </a>

            @guest
                <div class="hidden items-center gap-x-4 whitespace-nowrap md:flex lg:gap-x-8" data-test="nav-links">
                    <a href="{{ route('home') }}#features" class="text-sm font-medium text-muted-foreground hover:text-foreground">Features</a>
                    <a href="{{ route('home') }}#how-it-works" class="text-sm font-medium text-muted-foreground hover:text-foreground">How it works</a>
                </div>
            @endguest
        </div>

        {{-- Large screen --}}
        <div class="hidden items-center gap-x-2 whitespace-nowrap md:flex lg:gap-x-3">
            <x-theme-toggle data-test="theme-toggle" />

            @guest
                <a href="{{ route('login') }}" class="btn btn-outlined max-lg:px-3" data-test="nav-login">Log in</a>
                <a href="{{ route('register') }}" class="btn max-lg:px-3" data-test="nav-start">Get started</a>
            @endguest

            @auth
                <a href="{{ route('dashboard') }}" class="btn max-lg:px-3" data-test="nav-dashboard">Dashboard</a>
                <a href="{{ route('profile.edit') }}" class="btn btn-outlined max-lg:px-3" data-test="nav-profile">My profile</a>

                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-ghost max-lg:px-3" data-test="nav-logout">Log out</button>
                </form>
            @endauth
        </div>

        {{-- Small screen: theme button and menu button --}}
        <div class="flex items-center gap-x-2 md:hidden">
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
    <div id="mobile-menu" x-show="open" x-cloak class="border-t border-border px-6 pb-6 pt-4 md:hidden" data-test="nav-mobile">
        <div class="flex flex-col gap-y-3">
            @guest
                <a href="{{ route('home') }}#features" @click="open = false" class="py-2 text-base font-medium">Features</a>
                <a href="{{ route('home') }}#how-it-works" @click="open = false" class="py-2 text-base font-medium">How it works</a>
                <a href="{{ route('login') }}" class="btn btn-outlined" data-test="nav-login-mobile">Log in</a>
                <a href="{{ route('register') }}" class="btn" data-test="nav-start-mobile">Get started</a>
            @endguest

            @auth
                <a href="{{ route('dashboard') }}" class="btn" data-test="nav-dashboard-mobile">Dashboard</a>
                <a href="{{ route('profile.edit') }}" class="btn btn-outlined" data-test="nav-profile-mobile">My profile</a>

                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-ghost w-full" data-test="nav-logout-mobile">Log out</button>
                </form>
            @endauth
        </div>
    </div>
</header>
