{{--
    Bottom sheet on phones, centred dialog from `sm` up. Driven by the parent Alpine component.
      show / close              – Alpine expressions
      title / subtitle          – static text;  titleText / subtitleText – Alpine expressions
--}}
@props([
    'show',
    'close' => 'closeAll()',
    'title' => null,
    'titleText' => null,
    'subtitle' => null,
    'subtitleText' => null,
    'maxWidth' => 'sm:max-w-[30rem]',
])

<div x-show="{{ $show }}" x-cloak class="fixed inset-0 z-[60]" role="dialog" aria-modal="true"
    x-transition:leave="transition duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-100">
    <div x-show="{{ $show }}" x-transition.opacity.duration.200ms @click="{{ $close }}" class="backdrop"></div>

    <div class="pointer-events-none fixed inset-0 flex items-end justify-center sm:items-center sm:p-6">
        <div x-show="{{ $show }}"
            x-transition:enter="transition duration-300 ease-out-expo"
            x-transition:enter-start="translate-y-full sm:translate-y-2 sm:scale-[0.98] sm:opacity-0"
            x-transition:enter-end="translate-y-0 sm:scale-100 sm:opacity-100"
            x-transition:leave="transition duration-200 ease-in"
            x-transition:leave-start="translate-y-0 sm:scale-100 sm:opacity-100"
            x-transition:leave-end="translate-y-full sm:translate-y-2 sm:scale-[0.98] sm:opacity-0"
            class="dialog pointer-events-auto {{ $maxWidth }}">

            <div class="flex justify-center pt-2 sm:hidden" aria-hidden="true">
                <span class="h-1 w-9 rounded-full bg-line-strong"></span>
            </div>

            @if ($title || $titleText)
                <div class="flex items-start justify-between gap-4 px-5 pb-4 pt-4 sm:px-7 sm:pt-6">
                    <div class="min-w-0">
                        <h2 class="text-[1.4rem] font-medium leading-tight tracking-[-0.035em] text-fg"
                            @if ($titleText) x-text="{{ $titleText }}" @endif>{{ $title }}</h2>
                        @if ($subtitle || $subtitleText)
                            <p class="mt-1 text-[0.9375rem] text-fg-2" @if ($subtitleText) x-text="{{ $subtitleText }}" @endif>{{ $subtitle }}</p>
                        @endif
                    </div>
                    <button type="button" @click="{{ $close }}" class="btn btn-tertiary btn-sm btn-icon -mr-1.5" aria-label="Close">
                        <x-icon name="x" class="h-4 w-4" />
                    </button>
                </div>
            @endif

            <div class="dialog-body">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>
