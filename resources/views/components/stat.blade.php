{{-- KPI card: label + icon, figure (slot), supporting line. tone: neutral|pos|neg|warn|brand --}}
@props(['label', 'icon' => null, 'tone' => 'neutral', 'hint' => null])

<div {{ $attributes->merge(['class' => 'card card-body flex flex-col']) }}>
    <div class="flex items-center justify-between gap-2">
        <p class="text-[0.8125rem] font-medium text-fg-2">{{ $label }}</p>
        @if ($icon)
            <span class="icon-tile icon-tile-{{ $tone }} h-7 w-7 rounded-md"><x-icon :name="$icon" class="h-3.5 w-3.5" stroke="1.9" /></span>
        @endif
    </div>
    <div class="metric mt-3 truncate">{{ $slot }}</div>
    @if ($hint || isset($footer))
        <div class="mt-1.5 text-xs text-fg-3">{{ $footer ?? $hint }}</div>
    @endif
</div>
