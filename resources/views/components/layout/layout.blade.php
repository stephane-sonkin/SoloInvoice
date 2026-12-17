@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title ? $title.' - ' : '' }}{{ config('app.name') }}</title>
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="icon" href="/favicon.ico" sizes="any">

        {{-- Anti-flash : applique le thème avant le premier affichage (choix enregistré, sinon préférence du système). --}}
        <script>
            (function () {
                var theme = null;
                try {
                    theme = localStorage.getItem('theme');
                } catch (e) {}
                var isDark = theme === 'dark' || (theme !== 'light' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                document.documentElement.classList.toggle('dark', isDark);
            })();
        </script>

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-screen flex-col bg-background text-foreground antialiased">
        <x-layout.nav />

        <main class="flex-1">
            {{ $slot }}
        </main>

        <x-layout.footer />

        @session('success')
            <div
                x-data="{ show: true }"
                x-init="setTimeout(() => show = false, 3000)"
                x-show="show"
                x-transition.opacity.duration.600ms
                role="status"
                data-test="flash-success"
                class="fixed bottom-4 right-4 rounded-lg bg-primary px-4 py-3 text-primary-foreground shadow-lg"
            >
                {{ $value }}
            </div>
        @endsession
    </body>
</html>
