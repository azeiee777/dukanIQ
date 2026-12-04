@props(['size' => 'md', 'wordmark' => true])

@php
    [$box, $glyph, $text] = match ($size) {
        'sm' => ['h-7 w-7 rounded-lg', 'h-3.5 w-3.5', 'text-[0.95rem]'],
        'lg' => ['h-11 w-11 rounded-xl', 'h-5 w-5', 'text-xl'],
        default => ['h-8 w-8 rounded-lg', 'h-4 w-4', 'text-base'],
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <span class="{{ $box }} relative inline-flex flex-shrink-0 items-center justify-center bg-brand text-white"
        style="box-shadow: inset 0 1px 0 rgb(255 255 255 / 0.18), 0 1px 2px rgb(var(--shadow) / 0.2)">
        {{-- Mark: three rising bars. --}}
        <svg class="{{ $glyph }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true">
            <path d="M6 18v-4M12 18V9M18 18V5" />
        </svg>
    </span>
    @if ($wordmark)
        <span class="{{ $text }} font-semibold tracking-[-0.03em] text-fg">Dukan<span class="text-brand-fg">IQ</span></span>
    @endif
</span>
