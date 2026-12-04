@props(['icon' => 'document', 'title', 'body' => null])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center px-6 py-14 text-center']) }}>
    <span class="icon-tile icon-tile-neutral mb-4 h-11 w-11 rounded-xl"><x-icon :name="$icon" class="h-5 w-5" /></span>
    <h3 class="text-sm font-semibold text-fg">{{ $title }}</h3>
    @if ($body)
        <p class="mt-1 max-w-xs text-sm text-fg-2">{{ $body }}</p>
    @endif
    @if (trim($slot))
        <div class="mt-5">{{ $slot }}</div>
    @endif
</div>
