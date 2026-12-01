@props(['name', 'show' => false, 'maxWidth' => 'md'])

@php
$id = $name ?? md5($attributes->wire('model'));

$maxWidth = [
    'sm' => 'sm:max-w-sm',
    'md' => 'sm:max-w-md',
    'lg' => 'sm:max-w-lg',
    'xl' => 'sm:max-w-xl',
    '2xl' => 'sm:max-w-2xl',
][$maxWidth];
@endphp

<div
    x-data="{ show: @js($show) }"
    x-on:open-modal.window="$event.detail == '{{ $id }}' ? show = true : null"
    x-on:close.stop="show = false"
    x-on:keydown.escape.window="show = false"
    x-on:close-modal.window="$event.detail == '{{ $id }}' ? show = false : null"
    x-show="show"
    x-cloak
    x-transition:leave="transition duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-100"
    class="fixed inset-0 z-[70]"
    role="dialog" aria-modal="true"
>
    <div x-show="show" x-transition.opacity.duration.200ms class="sheet-backdrop" x-on:click="show = false"></div>

    <div class="pointer-events-none fixed inset-0 flex items-end justify-center sm:items-center sm:p-6">
        <div
            x-show="show"
            x-transition:enter="transition duration-300 ease-out-expo"
            x-transition:enter-start="translate-y-full opacity-0 sm:translate-y-3 sm:scale-[0.97]"
            x-transition:enter-end="translate-y-0 opacity-100 sm:scale-100"
            x-transition:leave="transition duration-200 ease-in"
            x-transition:leave-start="translate-y-0 opacity-100 sm:scale-100"
            x-transition:leave-end="translate-y-full opacity-0 sm:translate-y-3 sm:scale-[0.97]"
            class="sheet-panel pointer-events-auto {{ $maxWidth }}"
        >
            <div class="flex justify-center pt-2.5 sm:hidden" aria-hidden="true">
                <span class="h-1.5 w-10 rounded-full bg-ink-200 dark:bg-white/15"></span>
            </div>
            <div class="sheet-body pt-4 sm:pt-7">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>
