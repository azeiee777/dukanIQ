{{--
    Change vs a previous period. `invert` flips the colour meaning (for costs,
    going up is bad). Renders nothing when there is no comparison period.
--}}
@props(['current', 'previous' => null, 'invert' => false])
@php
    if ($previous === null) {
        return;
    }
    $cur = (float) $current;
    $prev = (float) $previous;
    if ($cur == 0.0 && $prev == 0.0) {
        return; // nothing in either period: a "0%" chip is just noise
    }
    $pct = $prev == 0.0 ? ($cur == 0.0 ? 0.0 : null) : (($cur - $prev) / abs($prev)) * 100;
    $up = $pct === null ? $cur > 0 : $pct > 0;
    $flat = $pct !== null && abs($pct) < 0.5;
    $good = $invert ? ! $up : $up;
    $state = $flat ? 'delta-flat' : ($good ? 'delta-good' : 'delta-bad');
    $text = $pct === null ? 'New' : ($flat ? '0%' : number_format(min(abs($pct), 999), abs($pct) < 10 ? 1 : 0) . '%');
@endphp
<span {{ $attributes->merge(['class' => "delta {$state}"]) }} title="Change versus the previous period">
    @unless ($flat)
        <svg class="h-3 w-3" viewBox="0 0 12 12" fill="currentColor" aria-hidden="true">
            <path d="{{ $up ? 'M6 2.5l3.5 4.5h-7z' : 'M6 9.5L2.5 5h7z' }}" />
        </svg>
    @endunless
    <span class="sr-only">{{ $up ? 'up' : 'down' }}</span>{{ $text }}
</span>
