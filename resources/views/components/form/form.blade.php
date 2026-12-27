@props(['title', 'description'])

<div class="mx-auto w-full max-w-md px-4 py-10 sm:py-16">
    <div class="form-enter">
        <div class="text-center">
            <h1 class="text-3xl font-bold tracking-tight">{{ $title }}</h1>
            <p class="mt-2 break-words text-muted-foreground">{{ $description }}</p>
        </div>

        <x-card class="mt-8 p-6 shadow-sm sm:p-8">
            {{ $slot }}
        </x-card>
    </div>
</div>
