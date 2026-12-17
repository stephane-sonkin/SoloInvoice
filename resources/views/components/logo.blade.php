@props(['iconOnly' => false])

<span {{ $attributes->class(['inline-flex items-center gap-2 font-bold']) }}>
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" class="size-[1.75em] shrink-0" @if ($iconOnly) role="img" aria-label="SoloInvoice" @else aria-hidden="true" @endif>
        <rect width="48" height="48" rx="11" class="fill-primary"/>
        <path d="M14 9h14l8 8v22a2 2 0 0 1-2 2H14a2 2 0 0 1-2-2V11a2 2 0 0 1 2-2Z" class="fill-white"/>
        <path d="M28 9v6a2 2 0 0 0 2 2h6" class="fill-primary-soft"/>
        <path d="m17.5 29.5 4.5 4.5 8.5-9.5" fill="none" class="stroke-primary dark:stroke-primary-foreground" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/>
    </svg>

    @unless ($iconOnly)
        <span class="tracking-tight"><span class="text-foreground">Solo</span><span class="text-primary">Invoice</span></span>
    @endunless
</span>
