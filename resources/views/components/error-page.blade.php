@props(['code', 'title', 'description', 'icon' => 'heroicon-o-question-mark-circle'])

<x-layout :title="$title">
    <section class="flex min-h-[60vh] items-center justify-center px-6 py-16" data-test="error-page">
        <div class="form-enter flex max-w-lg flex-col items-center gap-5 text-center">
            <span class="flex size-16 items-center justify-center rounded-full bg-primary-soft text-primary ring-1 ring-primary/20">
                <x-dynamic-component :component="$icon" class="size-8" aria-hidden="true" />
            </span>

            <p class="text-sm font-semibold tracking-widest text-muted-foreground" data-test="error-code">{{ $code }}</p>

            <h1 class="text-3xl font-bold tracking-tight text-balance sm:text-4xl" data-test="error-title">{{ $title }}</h1>

            <p class="text-lg leading-relaxed text-muted-foreground">{{ $description }}</p>

            @auth
                <a href="{{ route('dashboard') }}" class="btn mt-2" data-test="error-button">Back to dashboard</a>
            @else
                <a href="{{ route('home') }}" class="btn mt-2" data-test="error-button">Back to home</a>
            @endauth
        </div>
    </section>
</x-layout>
