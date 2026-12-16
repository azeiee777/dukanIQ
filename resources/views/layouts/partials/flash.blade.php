@if (session('success') || session('error'))
    @php $isError = (bool) session('error'); @endphp
    <div x-data="{ show: false }" x-init="$nextTick(() => show = true); setTimeout(() => show = false, 4500)"
        x-show="show" x-cloak
        x-transition:enter="transition duration-300 ease-out-expo"
        x-transition:enter-start="-translate-y-2 opacity-0 lg:translate-y-2"
        x-transition:enter-end="translate-y-0 opacity-100"
        x-transition:leave="transition duration-150 ease-in"
        x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
        class="fixed inset-x-4 top-[calc(4rem+env(safe-area-inset-top))] z-[80] mx-auto flex max-w-sm items-center gap-3 rounded-2xl bg-rail p-3 pr-2 text-white shadow-pop lg:inset-x-auto lg:bottom-6 lg:right-6 lg:top-auto"
        role="status" aria-live="polite">
        <span class="icon-tile {{ $isError ? 'icon-tile-neg' : 'icon-tile-pos' }} h-7 w-7 rounded-full">
            <x-icon :name="$isError ? 'alert-circle' : 'check'" class="h-4 w-4" stroke="2.2" />
        </span>
        <p class="flex-1 text-[0.9375rem] font-medium">{{ session('success') ?? session('error') }}</p>
        <button type="button" @click="show = false" class="btn btn-sm btn-icon text-rail-fg hover:text-white" aria-label="Dismiss">
            <x-icon name="x" class="h-4 w-4" />
        </button>
    </div>
@endif
