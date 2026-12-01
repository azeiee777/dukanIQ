@props(['title', 'subtitle' => null, 'icon' => null])

<div class="mb-8">
    @if ($icon)
        <span class="tile tile-brand mb-5 h-12 w-12 rounded-2xl"><x-icon :name="$icon" /></span>
    @endif
    <h1 class="text-[1.75rem] font-extrabold leading-tight tracking-tight text-ink-900 dark:text-white">{{ $title }}</h1>
    @if ($subtitle)
        <p class="mt-2 text-[0.95rem] leading-relaxed text-ink-500 dark:text-ink-400">{{ $subtitle }}</p>
    @endif
</div>
