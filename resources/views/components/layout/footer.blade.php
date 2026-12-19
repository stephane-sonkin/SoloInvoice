<footer class="border-t border-border bg-background" data-test="footer">
    <div class="mx-auto flex max-w-6xl flex-col items-center gap-4 px-6 py-10 text-center md:flex-row md:justify-between md:text-left">
        <div class="flex flex-col items-center gap-2 md:items-start">
            <x-logo class="text-lg" />
            <p class="text-sm text-muted-foreground">Simple invoicing for self-employed workers.</p>
        </div>
        <p class="text-sm text-muted-foreground">&copy; {{ now()->year }} SoloInvoice. All rights reserved.</p>
    </div>
</footer>
