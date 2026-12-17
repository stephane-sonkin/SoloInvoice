@props(['title'])

<x-card {{ $attributes->class('flex flex-col gap-4') }}>
    @isset($icon)
        <span class="flex size-12 items-center justify-center rounded-xl bg-primary-soft text-primary">
            {{ $icon }}
        </span>
    @endisset

    <h3 class="text-lg font-semibold">{{ $title }}</h3>
    <p class="text-sm leading-relaxed text-muted-foreground">{{ $slot }}</p>
</x-card>
