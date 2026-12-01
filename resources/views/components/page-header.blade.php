@props(['title', 'subtitle' => null, 'back' => null, 'backLabel' => 'Back'])

<header {{ $attributes->merge(['class' => 'mb-6 sm:mb-8']) }}>
    @if ($back)
        <a href="{{ $back }}"
            class="-ml-1 mb-3 inline-flex min-h-[36px] items-center gap-1 rounded-lg pr-2 text-sm font-semibold text-ink-500 transition hover:text-ink-900 dark:text-ink-400 dark:hover:text-white">
            <x-icon name="chevron-left" class="h-4 w-4" />
            {{ $backLabel }}
        </a>
    @endif

    <div class="flex items-end justify-between gap-4">
        <div class="min-w-0">
            @isset($eyebrow)
                <div class="mb-1.5 text-sm font-medium text-ink-500 dark:text-ink-400">{{ $eyebrow }}</div>
            @endisset
            <h1 class="truncate text-[1.75rem] font-extrabold leading-tight tracking-tight text-ink-900 dark:text-white sm:text-3xl">
                {{ $title }}
            </h1>
            @if ($subtitle)
                <p class="mt-1 text-sm text-ink-500 dark:text-ink-400 sm:text-[0.95rem]">{{ $subtitle }}</p>
            @endif
        </div>

        @isset($actions)
            <div class="hidden flex-shrink-0 items-center gap-2 sm:flex">
                {{ $actions }}
            </div>
        @endisset
    </div>
</header>
