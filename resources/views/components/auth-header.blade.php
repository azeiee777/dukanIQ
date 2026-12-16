@props(['title', 'subtitle' => null])

<div class="mb-7">
    <h1 class="text-[2.2rem] font-medium leading-[1.04] tracking-[-0.045em] text-fg">{{ $title }}</h1>
    @if ($subtitle)
        <p class="mt-3 leading-relaxed text-fg-2">{{ $subtitle }}</p>
    @endif
</div>
