{{-- One number on its own colour. tone: iris | mint | marigold | coral. as="button" makes it a control. --}}
@props(['label', 'tone' => 'iris', 'as' => 'div'])

<{{ $as }} @if ($as === 'button') type="button" @endif {{ $attributes->merge(['class' => "stat room-{$tone}"]) }}>
    <span class="stat-label"><span class="truncate">{{ $label }}</span>{{ $aside ?? '' }}</span>
    <span class="block min-w-0">
        <span class="metric block" style="overflow-wrap: anywhere">{{ $slot }}</span>
        @isset($note)<span class="stat-note block">{{ $note }}</span>@endisset
    </span>
</{{ $as }}>
