@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title ? $title.' - ' : '' }}{{ config('app.name') }}</title>
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="icon" href="/favicon.ico" sizes="any">

        {{-- Anti-flash: applies the theme before the first paint (saved choice, otherwise the system preference). --}}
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

        {{-- Error message (e.g. a refused deletion): same place as the success message, in red, and it stays longer. --}}
        @session('error')
            <div
                x-data="{ show: true }"
                x-init="setTimeout(() => show = false, 6000)"
                x-show="show"
                x-transition.opacity.duration.600ms
                role="alert"
                data-test="flash-error"
                class="fixed bottom-4 right-4 max-w-[calc(100vw-2rem)] rounded-lg bg-danger px-4 py-3 text-danger-foreground shadow-lg"
            >
                {{ $value }}
            </div>
        @endsession
    </body>
</html>
