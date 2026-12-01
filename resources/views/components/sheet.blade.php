{{--
    Bottom sheet on phones, centred dialog from `sm` up.

    Driven entirely by the parent Alpine component:
      show   – Alpine expression that is truthy while open (e.g. "showProductModal")
      close  – Alpine expression that closes it (e.g. "closeAll()")
      title / subtitle            – static text
      titleText / subtitleText    – Alpine expressions rendered with x-text
--}}
@props([
    'show',
    'close' => 'closeAll()',
    'title' => null,
    'titleText' => null,
    'subtitle' => null,
    'subtitleText' => null,
    'maxWidth' => 'sm:max-w-md',
])

<div x-show="{{ $show }}" x-cloak class="fixed inset-0 z-[60]" role="dialog" aria-modal="true"
    x-transition:leave="transition duration-200" x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-100">
    <div x-show="{{ $show }}" x-transition.opacity.duration.200ms @click="{{ $close }}" class="sheet-backdrop"></div>

    <div class="pointer-events-none fixed inset-0 flex items-end justify-center sm:items-center sm:p-6">
        <div x-show="{{ $show }}"
            x-transition:enter="transition duration-300 ease-out-expo"
            x-transition:enter-start="translate-y-full opacity-0 sm:translate-y-3 sm:scale-[0.97]"
            x-transition:enter-end="translate-y-0 opacity-100 sm:scale-100"
            x-transition:leave="transition duration-200 ease-in"
            x-transition:leave-start="translate-y-0 opacity-100 sm:scale-100"
            x-transition:leave-end="translate-y-full opacity-0 sm:translate-y-3 sm:scale-[0.97]"
            class="sheet-panel pointer-events-auto {{ $maxWidth }}">

            <div class="flex justify-center pt-2.5 sm:hidden" aria-hidden="true">
                <span class="h-1.5 w-10 rounded-full bg-ink-200 dark:bg-white/15"></span>
            </div>

            @if ($title || $titleText)
                <div class="flex items-start justify-between gap-4 px-5 pb-4 pt-3 sm:px-7 sm:pt-6">
                    <div class="min-w-0">
                        <h3 class="text-lg font-bold tracking-tight text-ink-900 dark:text-white"
                            @if ($titleText) x-text="{{ $titleText }}" @endif>{{ $title }}</h3>
                        @if ($subtitle || $subtitleText)
                            <p class="mt-0.5 truncate text-sm text-ink-500 dark:text-ink-400"
                                @if ($subtitleText) x-text="{{ $subtitleText }}" @endif>{{ $subtitle }}</p>
                        @endif
                    </div>
                    <button type="button" @click="{{ $close }}" class="icon-btn -mr-2 -mt-1" aria-label="Close">
                        <x-icon name="x" />
                    </button>
                </div>
            @endif

            <div class="sheet-body">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>
