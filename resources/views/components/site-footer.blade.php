{{-- The portal footer: DESIGN.md's "constellation map", minimal for now. Fine print,
 with the Service status link opposite it. [grid-area:footer] seats it in Flux's
 page grid on the app shell; on the brand pages there's no grid, so it does nothing. --}}
<footer class="border-edge border-t [grid-area:footer]">
    <div class="mx-auto flex w-full max-w-7xl flex-col gap-4 p-6 sm:flex-row sm:items-center sm:justify-between lg:px-8">
        <p class="text-muted text-sm">{{ __('© :year Solamnia', ['year' => now()->year]) }}</p>

        <div class="flex items-center gap-3">
            <span class="text-muted text-sm max-sm:hidden">{{ __('Having trouble connecting?') }}</span>
            <a href="https://status.solamnia.tv/"
                class="text-violet-text border-edge-top hover:bg-violet/10 inline-flex min-h-11 items-center gap-1 rounded-lg border px-4 text-[0.95rem] font-medium transition motion-reduce:transition-none">
                {{ __('Service status') }} <span aria-hidden="true">↗</span>
            </a>
        </div>
    </div>
</footer>
