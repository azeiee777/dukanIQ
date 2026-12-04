{{--
    Mirrored cash-flow bars: money in rises above the zero line, money out falls
    below it — one column per day/month, one shared scale. Hover/tap for values.

    Bars are SVG stretched to the container at a fixed height; axis labels are
    HTML so they stay legible at every screen size.
    buckets: [['label','full','sales','expenses'], ...]
--}}
@props(['buckets'])

@php
    $buckets = collect($buckets)->values();
    $n = max(1, $buckets->count());
    $maxUp = (float) $buckets->max('sales');
    $maxDown = (float) $buckets->max('expenses');
    $total = $maxUp + $maxDown;

    // Virtual canvas (stretched with preserveAspectRatio="none").
    [$W, $H, $pad] = [600, 180, 4];
    $plotH = $H - $pad * 2;
    $scale = $total > 0 ? $plotH / $total : 0;
    $zeroY = $pad + $maxUp * $scale;
    $colW = $W / $n;
    $barW = max(2, min(18, $colW * 0.6));
    $labelEvery = max(1, (int) ceil($n / 6));

    $compact = function (float $v) {
        $a = abs($v);
        $fmt = fn ($x) => rtrim(rtrim(number_format($x, 1, '.', ''), '0'), '.');
        return '₹' . match (true) {
            $a >= 1e7 => $fmt($a / 1e7) . 'Cr',
            $a >= 1e5 => $fmt($a / 1e5) . 'L',
            $a >= 1e3 => $fmt($a / 1e3) . 'k',
            default => $fmt($a),
        };
    };
    $rect = function ($x, $from, $to) use ($barW) {
        $h = abs($to - $from);
        if ($h <= 0.5) return null;
        return sprintf('<rect x="%.2f" y="%.2f" width="%.2f" height="%.2f" rx="1.5" />', $x, min($from, $to), $barW, $h);
    };
    $js = $buckets->map(fn ($b) => [
        'full' => $b['full'],
        'in' => '₹' . number_format($b['sales']),
        'out' => '₹' . number_format($b['expenses']),
        'net' => ($b['sales'] - $b['expenses'] < 0 ? '−' : '+') . '₹' . number_format(abs($b['sales'] - $b['expenses'])),
        'neg' => $b['sales'] - $b['expenses'] < 0,
    ]);
@endphp

@if ($total <= 0)
    <div {{ $attributes->merge(['class' => 'flex min-h-[12rem] flex-col items-center justify-center rounded-xl border border-dashed border-line text-center']) }}>
        <x-icon name="chart" class="mb-2 h-5 w-5 text-fg-3" />
        <p class="text-sm text-fg-2">No money movement in this window yet</p>
    </div>
@else
    <div {{ $attributes->merge(['class' => 'flex gap-2']) }}
        x-data="{ hover: null, cols: {{ \Illuminate\Support\Js::from($js) }} }" @mouseleave="hover = null">
        {{-- Y axis (HTML for legibility) --}}
        <div class="relative h-44 w-11 flex-shrink-0 text-right text-[11px] leading-none text-fg-3 num" aria-hidden="true">
            <span class="absolute right-0 top-0">{{ $compact($maxUp) }}</span>
            <span class="absolute right-0 -translate-y-1/2" style="top: {{ $zeroY / $H * 100 }}%">0</span>
            @if ($maxDown > 0)<span class="absolute bottom-0 right-0">−{{ $compact($maxDown) }}</span>@endif
        </div>

        <div class="relative min-w-0 flex-1">
            <svg viewBox="0 0 {{ $W }} {{ $H }}" preserveAspectRatio="none" class="block h-44 w-full select-none" role="img"
                aria-label="Cash flow: {{ $n }} periods. Money in totals ₹{{ number_format($buckets->sum('sales')) }}, money out totals ₹{{ number_format($buckets->sum('expenses')) }}. Bars above the line are money in, below are money out.">
                @foreach ($buckets as $i => $b)
                    @php $cx = $colW * $i; $x = $cx + ($colW - $barW) / 2; @endphp
                    <rect x="{{ $cx }}" y="0" width="{{ $colW }}" height="{{ $H }}" class="fill-fg" :fill-opacity="hover === {{ $i }} ? 0.06 : 0" />
                    <g class="fill-chart-pos" :opacity="hover === null || hover === {{ $i }} ? 1 : 0.4">{!! $rect($x, $zeroY - 1, $zeroY - 1 - max(0, $b['sales'] * $scale - 1)) !!}</g>
                    <g class="fill-chart-neg" :opacity="hover === null || hover === {{ $i }} ? 1 : 0.4">{!! $rect($x, $zeroY + 1, $zeroY + 1 + max(0, $b['expenses'] * $scale - 1)) !!}</g>
                @endforeach
                <line x1="0" x2="{{ $W }}" y1="{{ $zeroY }}" y2="{{ $zeroY }}" style="stroke: rgb(var(--line-strong))" stroke-width="1" vector-effect="non-scaling-stroke" />
                @foreach ($buckets as $i => $b)
                    <rect x="{{ $colW * $i }}" y="0" width="{{ $colW }}" height="{{ $H }}" fill="transparent" @mouseenter="hover = {{ $i }}" @touchstart.passive="hover = {{ $i }}" />
                @endforeach
            </svg>

            {{-- X axis --}}
            <div class="relative mt-2 h-4 text-[11px] text-fg-3" aria-hidden="true">
                @foreach ($buckets as $i => $b)
                    @php
                        // Phones get half as many labels; the last label always shows, with room around it.
                        $phoneEvery = $labelEvery * 2;
                        $onDesktop = $i === $n - 1 || ($i % $labelEvery === 0 && ($n - 1 - $i) * 2 >= $labelEvery);
                        $onPhone = $i === $n - 1 || ($i % $phoneEvery === 0 && ($n - 1 - $i) * 2 >= $phoneEvery);
                    @endphp
                    @if ($onDesktop || $onPhone)
                        <span class="absolute -translate-x-1/2 whitespace-nowrap {{ $onPhone ? '' : 'hidden sm:inline' }} {{ $onDesktop ? '' : 'sm:hidden' }}" style="left: {{ ($i + 0.5) / $n * 100 }}%">{{ $b['label'] }}</span>
                    @endif
                @endforeach
            </div>

            <template x-if="hover !== null">
                <div class="pointer-events-none absolute top-0 z-10 w-44 -translate-x-1/2 rounded-lg border border-line bg-surface-3 p-2.5 text-xs shadow-pop"
                    :style="`left: clamp(5.5rem, ${ (hover + 0.5) / {{ $n }} * 100 }%, calc(100% - 5.5rem))`">
                    <p class="mb-1.5 font-medium text-fg" x-text="cols[hover].full"></p>
                    <p class="flex justify-between gap-3"><span class="flex items-center gap-1.5 text-fg-2"><span class="h-2 w-2 rounded-sm bg-chart-pos"></span>Money in</span><span class="num font-medium text-fg" x-text="cols[hover].in"></span></p>
                    <p class="mt-1 flex justify-between gap-3"><span class="flex items-center gap-1.5 text-fg-2"><span class="h-2 w-2 rounded-sm bg-chart-neg"></span>Money out</span><span class="num font-medium text-fg" x-text="cols[hover].out"></span></p>
                    <p class="mt-1.5 flex justify-between gap-3 border-t border-line pt-1.5"><span class="text-fg-2">Net</span><span class="num font-medium" :class="cols[hover].neg ? 'text-neg' : 'text-pos'" x-text="cols[hover].net"></span></p>
                </div>
            </template>
        </div>
    </div>
@endif
