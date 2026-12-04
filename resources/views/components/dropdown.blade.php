{{--
    Accessible-enough menu: click to toggle, closes on outside click, Escape, or choosing an item.
    align: right (default) | left | up (opens upward, full width of trigger, for the sidebar footer)
--}}
@props(['align' => 'right', 'width' => 'w-48'])

@php
    $position = match ($align) {
        'left' => 'left-0 top-full mt-1.5 origin-top-left',
        'up' => 'bottom-full left-0 mb-1.5 origin-bottom-left',
        default => 'right-0 top-full mt-1.5 origin-top-right',
    };
@endphp

<div {{ $attributes->merge(['class' => 'relative']) }} x-data="{ open: false }" @keydown.escape.window="open = false" @click.outside="open = false">
    <div @click="open = !open" :aria-expanded="open" aria-haspopup="menu">
        {{ $trigger }}
    </div>

    <div x-show="open" x-cloak role="menu" @click="open = false"
        x-transition:enter="transition duration-150 ease-out-expo"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition duration-100 ease-in"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="menu {{ $width }} {{ $position }}">
        {{ $slot }}
    </div>
</div>
