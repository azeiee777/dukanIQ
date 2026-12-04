@props(['title', 'subtitle' => null, 'icon' => null])

<div class="mb-7">
    @if ($icon)
        <span class="icon-tile icon-tile-brand mb-5 h-10 w-10 rounded-xl"><x-icon :name="$icon" class="h-[1.1rem] w-[1.1rem]" /></span>
    @endif
    <h1 class="text-2xl font-semibold tracking-[-0.025em] text-fg">{{ $title }}</h1>
    @if ($subtitle)
        <p class="mt-1.5 text-sm leading-relaxed text-fg-2">{{ $subtitle }}</p>
    @endif
</div>
