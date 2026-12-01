@props(['size' => 'md', 'wordmark' => true])

@php
    [$box, $glyph, $text] = match ($size) {
        'sm' => ['h-8 w-8 rounded-[0.7rem]', 'h-4 w-4', 'text-base'],
        'lg' => ['h-14 w-14 rounded-2xl', 'h-7 w-7', 'text-2xl'],
        default => ['h-10 w-10 rounded-xl', 'h-5 w-5', 'text-lg'],
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <span
        class="{{ $box }} relative inline-flex flex-shrink-0 items-center justify-center bg-gradient-to-br from-brand-500 to-brand-800 text-white shadow-brand ring-1 ring-inset ring-white/15">
        {{-- Mark: three rising bars — "your shop, growing". --}}
        <svg class="{{ $glyph }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.75"
            stroke-linecap="round" aria-hidden="true">
            <path d="M6 18v-4M12 18V9M18 18V5" />
        </svg>
    </span>
    @if ($wordmark)
        <span class="{{ $text }} font-extrabold tracking-tight text-ink-900 dark:text-white">Dukan<span
                class="text-brand-600 dark:text-brand-400">IQ</span></span>
    @endif
</span>
