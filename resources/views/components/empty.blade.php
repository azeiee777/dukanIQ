@props(['who' => 'coin', 'title', 'body' => null])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center px-6 pb-12 pt-8 text-center']) }}>
    <x-buddy :who="$who" class="!w-28" />
    <h3 class="mt-4 text-lg font-medium tracking-[-0.025em] text-fg">{{ $title }}</h3>
    @if ($body)
        <p class="mt-1.5 max-w-sm text-[0.9375rem] leading-relaxed text-fg-2">{{ $body }}</p>
    @endif
    @if (trim($slot))
        <div class="mt-5">{{ $slot }}</div>
    @endif
</div>
