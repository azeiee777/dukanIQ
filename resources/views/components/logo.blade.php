@props(['wordmark' => true, 'onDark' => false])

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 text-[1.15rem] font-semibold tracking-[-0.035em] ' . ($onDark ? 'text-white' : 'text-fg')]) }}>
    <span class="inline-grid h-8 w-8 flex-none -rotate-6 place-items-center rounded-[0.6rem] bg-[#5a3ff0] text-white" style="box-shadow: inset 0 1px 0 rgb(255 255 255 / .35)">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true"><path d="M6 18v-4M12 18V9M18 18V5" /></svg>
    </span>
    @if ($wordmark)
        <span>DukanIQ</span>
    @endif
</span>
