@props(['href'])

{{-- Link back to the previous page, above the content. --}}
<a href="{{ $href }}" {{ $attributes->class('-ml-2 inline-flex min-h-11 items-center gap-x-2 rounded-lg px-2 text-sm font-medium text-muted-foreground hover:text-foreground focus-visible:outline-2 focus-visible:outline-primary') }}>
    <x-heroicon-o-arrow-left class="size-4" aria-hidden="true" />
    {{ $slot }}
</a>
