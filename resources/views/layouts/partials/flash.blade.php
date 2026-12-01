@if (session('success') || session('error'))
    @php $isError = (bool) session('error'); @endphp
    <div x-data="{ show: false }" x-init="$nextTick(() => show = true); setTimeout(() => show = false, 4500)"
        x-show="show" x-cloak
        x-transition:enter="transition duration-300 ease-out-expo"
        x-transition:enter-start="-translate-y-3 opacity-0 lg:translate-y-3"
        x-transition:enter-end="translate-y-0 opacity-100"
        x-transition:leave="transition duration-200 ease-in"
        x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
        class="fixed inset-x-4 top-[calc(4rem+env(safe-area-inset-top))] z-[80] mx-auto flex max-w-sm items-center gap-3 rounded-2xl bg-ink-900 p-3 pr-2 text-white shadow-pop dark:bg-white dark:text-ink-900 lg:inset-x-auto lg:bottom-6 lg:right-6 lg:top-auto"
        role="status" aria-live="polite">
        <span class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-xl {{ $isError ? 'bg-rose-500' : 'bg-mint-500' }} text-white">
            <x-icon :name="$isError ? 'alert-circle' : 'check'" class="h-4 w-4" stroke="2.4" />
        </span>
        <p class="flex-1 text-sm font-semibold">{{ session('success') ?? session('error') }}</p>
        <button type="button" @click="show = false"
            class="flex h-9 w-9 items-center justify-center rounded-xl text-white/60 transition hover:bg-white/10 hover:text-white dark:text-ink-500 dark:hover:bg-ink-100 dark:hover:text-ink-900"
            aria-label="Dismiss">
            <x-icon name="x" class="h-4 w-4" />
        </button>
    </div>
@endif
