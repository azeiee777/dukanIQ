{{-- Global confirmation dialog for <form data-confirm="..."> (see resources/js/app.js). --}}
<div x-data x-show="$store.confirm.open" x-cloak class="fixed inset-0 z-[90]" role="alertdialog" aria-modal="true"
    aria-labelledby="confirm-title" @keydown.escape.window="$store.confirm.cancel()"
    x-transition:leave="transition duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-100">
    <div x-show="$store.confirm.open" x-transition.opacity.duration.150ms class="backdrop" @click="$store.confirm.cancel()"></div>
    <div class="pointer-events-none fixed inset-0 flex items-end justify-center p-0 sm:items-center sm:p-6">
        <div x-show="$store.confirm.open"
            x-transition:enter="transition duration-200 ease-out-expo" x-transition:enter-start="translate-y-4 opacity-0 sm:translate-y-0 sm:scale-95" x-transition:enter-end="translate-y-0 opacity-100 sm:scale-100"
            x-transition:leave="transition duration-150 ease-in" x-transition:leave-start="opacity-100 sm:scale-100" x-transition:leave-end="translate-y-4 opacity-0 sm:translate-y-0 sm:scale-95"
            class="dialog pointer-events-auto sm:max-w-sm">
            <div class="dialog-body pt-6">
                <div class="flex gap-3.5">
                    <span class="icon-tile icon-tile-neg h-9 w-9 rounded-full"><x-icon name="warning" class="h-4 w-4" /></span>
                    <div class="min-w-0">
                        <h2 id="confirm-title" class="text-xl font-medium tracking-[-0.03em] text-fg" x-text="$store.confirm.title"></h2>
                        <p class="mt-1.5 leading-relaxed text-fg-2" x-text="$store.confirm.message"></p>
                    </div>
                </div>
                <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <button type="button" class="btn btn-secondary" @click="$store.confirm.cancel()">Cancel</button>
                    <button type="button" class="btn btn-destructive" @click="$store.confirm.accept()" x-text="$store.confirm.action">Delete</button>
                </div>
            </div>
        </div>
    </div>
</div>
