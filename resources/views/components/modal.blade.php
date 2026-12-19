@props(['name', 'title', 'open' => false])

{{--
    Dialog opened by the `open-modal` event (detail = the modal name) and closed by `close-modal`,
    Escape, a click on the dark background, or the close button.
    `open` makes it open on its own (e.g. a form with validation errors).
    x-cloak: the modal never shows before Alpine is ready.
--}}
<div
    x-data="{ show: @js($open), name: @js($name) }"
    x-show="show"
    x-cloak
    x-transition:enter="transition ease-out duration-200 motion-reduce:transition-none"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-150 motion-reduce:transition-none"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    @open-modal.window="if ($event.detail === name) show = true"
    @close-modal="show = false"
    @keydown.escape.window="show = false"
    class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modal-{{ $name }}-title"
    data-test="modal-{{ $name }}"
>
    {{-- The panel grows slightly from the centre; the content scrolls on a small screen. --}}
    <x-card
        x-show="show"
        @click.outside="show = false"
        x-transition:enter="transition ease-out duration-200 motion-reduce:transition-none"
        x-transition:enter-start="opacity-0 scale-95 translate-y-2"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150 motion-reduce:transition-none"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="flex max-h-[calc(100dvh-2rem)] w-full max-w-lg flex-col p-0! shadow-xl"
    >
        <div class="flex items-center justify-between gap-x-4 px-6 pb-2 pt-4">
            <h2 id="modal-{{ $name }}-title" class="text-xl font-bold">{{ $title }}</h2>

            <button
                type="button"
                @click="show = false"
                aria-label="Close"
                class="-mr-2 grid size-11 shrink-0 place-items-center rounded-lg text-muted-foreground hover:bg-primary-soft hover:text-foreground focus-visible:outline-2 focus-visible:outline-primary"
                data-test="modal-close-{{ $name }}"
            >
                <x-heroicon-o-x-mark class="size-6" aria-hidden="true" />
            </button>
        </div>

        <div class="overflow-y-auto px-6 pb-6 pt-2">
            {{ $slot }}
        </div>
    </x-card>
</div>
