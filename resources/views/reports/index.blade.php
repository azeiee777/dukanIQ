<x-app-layout>
    @php
        $activeRange = $hasCustomRange ? 'custom' : (in_array($filters['date'] ?? null, ['today', 'month'], true) ? $filters['date'] : 'all');
        $rangeLabel = match ($activeRange) {
            'custom' => \Carbon\Carbon::parse($filters['start_date'])->format('d M Y') . ' – ' . \Carbon\Carbon::parse($filters['end_date'])->format('d M Y'),
            'today' => 'Today',
            'month' => now()->format('F Y'),
            default => 'All time',
        };
        $exportParams = $hasCustomRange
            ? ['start_date' => $filters['start_date'], 'end_date' => $filters['end_date']]
            : ['date' => $filters['date']];

        $income = $summary['income'];
        $expense = $summary['expense'];
        $profit = $summary['profit'];
        $margin = $income > 0 ? round(($profit / $income) * 100, 1) : null;

        // Compact Indian notation for axis ticks: ₹950, ₹12k, ₹1.5L, ₹2Cr.
        $compact = function (float $v) {
            $a = abs($v);
            $fmt = fn ($n) => rtrim(rtrim(number_format($n, 1, '.', ''), '0'), '.');
            return match (true) {
                $a >= 1e7 => '₹' . $fmt($v / 1e7) . 'Cr',
                $a >= 1e5 => '₹' . $fmt($v / 1e5) . 'L',
                $a >= 1e3 => '₹' . $fmt($v / 1e3) . 'k',
                default => '₹' . $fmt($v),
            };
        };

        // ---- Trend chart geometry (grouped bars, one shared y-axis) ----
        $maxVal = max(1, $trend->max(fn ($m) => max($m['sales'], $m['expenses'])));
        $raw = $maxVal / 4;
        $pow = 10 ** floor(log10($raw));
        $step = collect([1, 2, 2.5, 5, 10])->map(fn ($f) => $f * $pow)->first(fn ($s) => $s >= $raw);
        $yMax = $step * 4;
        [$W, $H, $L, $R, $T, $B] = [640, 240, 52, 8, 12, 28];
        $plotW = $W - $L - $R;
        $plotH = $H - $T - $B;
        $groupW = $plotW / $trend->count();
        $barW = min(22, ($groupW - 24) / 2);
        $bar = function ($x, $value) use ($yMax, $plotH, $T, $barW) {
            $h = $yMax > 0 ? ($value / $yMax) * $plotH : 0;
            if ($h <= 0) return null;
            $y = $T + $plotH - $h;
            $r = min(4, $h, $barW / 2);
            return sprintf('M%.1f %.1fV%.1fQ%.1f %.1f %.1f %.1fH%.1fQ%.1f %.1f %.1f %.1fV%.1fZ',
                $x, $y + $h, $y + $r, $x, $y, $x + $r, $y, $x + $barW - $r, $x + $barW, $y, $x + $barW, $y + $r, $y + $h);
        };
        $hasTrend = $trend->sum(fn ($m) => $m['sales'] + $m['expenses']) > 0;
        $trendJs = $trend->values()->map(fn ($m) => [
            'full' => $m['full'],
            'sales' => '₹' . number_format($m['sales']),
            'expenses' => '₹' . number_format($m['expenses']),
            'net' => ($m['sales'] - $m['expenses'] < 0 ? '−' : '+') . '₹' . number_format(abs($m['sales'] - $m['expenses'])),
            'negative' => $m['sales'] - $m['expenses'] < 0,
        ]);

        $catTotal = max(1, $expenseByCategory->sum());
        $catMax = max(1, $expenseByCategory->max() ?? 0);
    @endphp

    <div x-data="{ view: 'chart', hover: null, showRange: {{ $hasCustomRange ? 'true' : 'false' }}, months: {{ \Illuminate\Support\Js::from($trendJs) }} }" class="animate-fade-in">
        <x-page-header title="Reports" description="Profit & loss, spending patterns and ready-to-share Excel exports.">
            <x-slot:actions>
                <a href="{{ route('transactions.export', $exportParams) }}" class="btn btn-primary"><x-icon name="download" class="h-4 w-4" /> Export report</a>
            </x-slot:actions>
        </x-page-header>

        {{-- Period --}}
        <div class="mb-5 flex flex-wrap items-center gap-3">
            <div class="-mx-4 overflow-x-auto px-4 no-scrollbar sm:mx-0 sm:px-0">
                <div class="segmented" role="tablist" aria-label="Period">
                    @foreach (['today' => 'Today', 'month' => 'This month', 'all' => 'All time'] as $key => $label)
                        <a href="{{ route('reports.index', ['date' => $key]) }}" role="tab" aria-selected="{{ $activeRange === $key ? 'true' : 'false' }}"
                            class="segment {{ $activeRange === $key ? 'segment-active' : '' }}">{{ $label }}</a>
                    @endforeach
                    <button type="button" role="tab" @click="showRange = !showRange" :aria-expanded="showRange" class="segment {{ $activeRange === 'custom' ? 'segment-active' : '' }}">
                        <x-icon name="calendar" class="h-3.5 w-3.5" /> {{ $activeRange === 'custom' ? $rangeLabel : 'Custom' }}
                    </button>
                </div>
            </div>
            <span class="caption hidden sm:inline">{{ $summary['count'] }} {{ \Illuminate\Support\Str::plural('transaction', $summary['count']) }}</span>
        </div>

        <div x-show="showRange" x-cloak x-transition.opacity class="card card-body mb-5">
            <form method="GET" action="{{ route('reports.index') }}" class="grid grid-cols-2 gap-3 sm:grid-cols-[minmax(0,12rem)_minmax(0,12rem)_auto] sm:items-end">
                <div>
                    <label for="r-start" class="label">From</label>
                    <input id="r-start" type="date" name="start_date" value="{{ $filters['start_date'] ?? '' }}" required class="input">
                </div>
                <div>
                    <label for="r-end" class="label">To</label>
                    <input id="r-end" type="date" name="end_date" value="{{ $filters['end_date'] ?? '' }}" required class="input">
                </div>
                <div class="col-span-2 sm:col-span-1"><button type="submit" class="btn btn-primary w-full sm:w-auto">Apply range</button></div>
            </form>
        </div>

        {{-- Summary --}}
        <section class="grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4" aria-label="Period summary">
            <x-stat label="Sales" icon="arrow-in" tone="pos" :hint="$summary['salesCount'] . ' ' . \Illuminate\Support\Str::plural('sale', $summary['salesCount'])"><x-money :value="$income" /></x-stat>
            <x-stat label="Expenses" icon="arrow-out" tone="neg" :hint="$expenseByCategory->count() . ' ' . \Illuminate\Support\Str::plural('category', $expenseByCategory->count())"><x-money :value="$expense" /></x-stat>
            <x-stat :label="$profit < 0 ? 'Net loss' : 'Net profit'" icon="trending-up" :tone="$profit < 0 ? 'neg' : 'pos'" :hint="$rangeLabel">
                <span class="{{ $profit < 0 ? 'text-neg' : '' }}"><x-money :value="$profit" /></span>
            </x-stat>
            <x-stat label="Profit margin" icon="percent" tone="brand" hint="Net profit ÷ sales">{{ $margin !== null ? $margin . '%' : '—' }}</x-stat>
        </section>

        <div class="mt-4 grid gap-4 lg:mt-6 lg:gap-6 xl:grid-cols-12">
            {{-- Trend --}}
            <section class="card overflow-hidden xl:col-span-8" aria-labelledby="trend-heading">
                <div class="card-head flex-wrap">
                    <div>
                        <h2 id="trend-heading" class="card-title">Sales vs expenses</h2>
                        <p class="caption">Last 6 months</p>
                    </div>
                    <div class="flex items-center gap-4">
                        <div class="flex items-center gap-3 text-xs text-fg-2" aria-hidden="true">
                            <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-chart-pos"></span> Sales</span>
                            <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-chart-neg"></span> Expenses</span>
                        </div>
                        <div class="segmented" role="tablist" aria-label="View as">
                            <button type="button" role="tab" @click="view = 'chart'" :class="view === 'chart' ? 'segment-active' : ''" class="segment h-7 px-2.5 text-xs">Chart</button>
                            <button type="button" role="tab" @click="view = 'table'" :class="view === 'table' ? 'segment-active' : ''" class="segment h-7 px-2.5 text-xs">Table</button>
                        </div>
                    </div>
                </div>

                @if ($hasTrend)
                    <div x-show="view === 'chart'" class="relative px-3 pb-3 pt-4 sm:px-5" @mouseleave="hover = null">
                        <svg viewBox="0 0 {{ $W }} {{ $H }}" class="h-auto w-full" role="img"
                            aria-label="Grouped bar chart of monthly sales and expenses for the last six months. Use the Table view for exact values.">
                            @for ($i = 0; $i <= 4; $i++)
                                @php $gy = $T + $plotH - ($plotH * $i / 4); @endphp
                                <line x1="{{ $L }}" x2="{{ $W - $R }}" y1="{{ $gy }}" y2="{{ $gy }}" class="stroke-chart-grid" stroke-width="1" @if ($i === 0) style="stroke: rgb(var(--line-strong))" @endif />
                                <text x="{{ $L - 10 }}" y="{{ $gy + 4 }}" text-anchor="end" class="fill-fg-3 num" font-size="11">{{ $compact($step * $i) }}</text>
                            @endfor
                            @foreach ($trend as $i => $m)
                                @php $gx = $L + $groupW * $i; $x0 = $gx + ($groupW - ($barW * 2 + 2)) / 2; @endphp
                                <rect x="{{ $gx }}" y="{{ $T }}" width="{{ $groupW }}" height="{{ $plotH }}" class="fill-fg" :fill-opacity="hover === {{ $i }} ? 0.04 : 0" />
                                @if ($p = $bar($x0, $m['sales']))<path d="{{ $p }}" class="fill-chart-pos transition-opacity" :opacity="hover === null || hover === {{ $i }} ? 1 : 0.35" />@endif
                                @if ($p = $bar($x0 + $barW + 2, $m['expenses']))<path d="{{ $p }}" class="fill-chart-neg transition-opacity" :opacity="hover === null || hover === {{ $i }} ? 1 : 0.35" />@endif
                                <text x="{{ $gx + $groupW / 2 }}" y="{{ $H - 8 }}" text-anchor="middle" font-size="11" class="{{ $i === 5 ? 'fill-fg-2 font-medium' : 'fill-fg-3' }}">{{ $m['label'] }}</text>
                                <rect x="{{ $gx }}" y="0" width="{{ $groupW }}" height="{{ $H }}" fill="transparent" @mouseenter="hover = {{ $i }}" @touchstart.passive="hover = {{ $i }}" />
                            @endforeach
                        </svg>

                        <template x-if="hover !== null">
                            <div class="pointer-events-none absolute top-3 z-10 w-44 -translate-x-1/2 rounded-lg border border-line bg-surface-3 p-2.5 text-xs shadow-pop"
                                :style="`left: clamp(5.75rem, calc(${ ({{ $L }} + {{ $groupW }} * (hover + 0.5)) / {{ $W }} * 100 }%), calc(100% - 5.75rem))`">
                                <p class="mb-1.5 font-medium text-fg" x-text="months[hover].full"></p>
                                <p class="flex justify-between gap-3"><span class="flex items-center gap-1.5 text-fg-2"><span class="h-2 w-2 rounded-sm bg-chart-pos"></span>Sales</span><span class="num font-medium text-fg" x-text="months[hover].sales"></span></p>
                                <p class="mt-1 flex justify-between gap-3"><span class="flex items-center gap-1.5 text-fg-2"><span class="h-2 w-2 rounded-sm bg-chart-neg"></span>Expenses</span><span class="num font-medium text-fg" x-text="months[hover].expenses"></span></p>
                                <p class="mt-1.5 flex justify-between gap-3 border-t border-line pt-1.5"><span class="text-fg-2">Net</span><span class="num font-medium" :class="months[hover].negative ? 'text-neg' : 'text-pos'" x-text="months[hover].net"></span></p>
                            </div>
                        </template>
                    </div>

                    <div x-show="view === 'table'" x-cloak class="overflow-x-auto">
                        <table class="table">
                            <thead><tr><th scope="col">Month</th><th scope="col" class="text-right">Sales</th><th scope="col" class="text-right">Expenses</th><th scope="col" class="text-right">Net</th></tr></thead>
                            <tbody>
                                @foreach ($trend as $m)
                                    @php $net = $m['sales'] - $m['expenses']; @endphp
                                    <tr>
                                        <td class="text-fg">{{ $m['full'] }}</td>
                                        <td class="col-num text-fg-2"><x-money :value="$m['sales']" /></td>
                                        <td class="col-num text-fg-2"><x-money :value="$m['expenses']" /></td>
                                        <td class="col-num font-medium {{ $net < 0 ? 'text-neg' : 'text-fg' }}">{{ $net > 0 ? '+' : '' }}<x-money :value="$net" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <x-empty icon="chart" title="No activity in the last 6 months" body="Once you record sales and expenses, monthly trends appear here." />
                @endif
            </section>

            {{-- Expense breakdown --}}
            <section class="card overflow-hidden xl:col-span-4" aria-labelledby="cat-heading">
                <div class="card-head">
                    <div>
                        <h2 id="cat-heading" class="card-title">Where the money went</h2>
                        <p class="caption">Expenses by category · {{ $rangeLabel }}</p>
                    </div>
                </div>
                @if ($expenseByCategory->count())
                    <ul class="space-y-4 p-4 sm:p-5">
                        @foreach ($expenseByCategory as $name => $amount)
                            <li>
                                <div class="mb-1.5 flex items-baseline justify-between gap-3 text-sm">
                                    <span class="truncate text-fg">{{ $name }}</span>
                                    <span class="num whitespace-nowrap font-medium text-fg"><x-money :value="$amount" /> <span class="ml-1 text-xs font-normal text-fg-3">{{ round($amount / $catTotal * 100) }}%</span></span>
                                </div>
                                <div class="h-2 overflow-hidden rounded-full bg-surface-2" role="presentation">
                                    <div class="h-full rounded-full bg-chart-neg" style="width: {{ max(2, $amount / $catMax * 100) }}%"></div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <x-empty icon="pie" title="No expenses in this period" />
                @endif
            </section>

            {{-- P&L statement --}}
            <section class="card overflow-hidden xl:col-span-7" aria-labelledby="pl-heading">
                <div class="card-head">
                    <div>
                        <h2 id="pl-heading" class="card-title">Profit &amp; loss statement</h2>
                        <p class="caption">{{ $rangeLabel }}</p>
                    </div>
                    <a href="{{ route('transactions.export', $exportParams) }}" class="btn btn-tertiary btn-sm -mr-1.5"><x-icon name="download" class="h-3.5 w-3.5" /> Excel</a>
                </div>
                <table class="table [&_td]:h-11">
                    <tbody>
                        <tr><td class="font-medium text-fg">Sales</td><td class="col-num font-medium text-fg"><x-money :value="$income" :decimals="2" /></td></tr>
                        @forelse ($expenseByCategory as $name => $amount)
                            <tr><td class="!pl-9 text-fg-2">{{ $name }}</td><td class="col-num text-fg-2">(<x-money :value="$amount" :decimals="2" />)</td></tr>
                        @empty
                            <tr><td class="!pl-9 text-fg-3">No expenses</td><td class="col-num text-fg-3">—</td></tr>
                        @endforelse
                        <tr><td class="font-medium text-fg">Total expenses</td><td class="col-num font-medium text-fg">(<x-money :value="$expense" :decimals="2" />)</td></tr>
                    </tbody>
                </table>
                <div class="flex items-center justify-between gap-3 border-t border-line bg-surface-2 px-5 py-3.5">
                    <span class="text-sm font-semibold text-fg">{{ $profit < 0 ? 'Net loss' : 'Net profit' }}</span>
                    <span class="num text-base font-semibold {{ $profit < 0 ? 'text-neg' : 'text-fg' }}"><x-money :value="$profit" :decimals="2" /></span>
                </div>
            </section>

            {{-- Snapshot + exports --}}
            <div class="grid content-start gap-4 md:grid-cols-2 lg:gap-6 xl:col-span-5 xl:grid-cols-1">
                <section class="card" aria-labelledby="snap-heading">
                    <div class="card-head"><h2 id="snap-heading" class="card-title">Business snapshot</h2><span class="caption">Right now</span></div>
                    <div class="grid grid-cols-2 text-sm">
                        @foreach ([
                            ['Stock value', $stockValue, 'text-fg', route('stock.index')],
                            ['Low-stock items', null, $lowStockCount ? 'text-warn' : 'text-fg', route('stock.index')],
                            ['Receivable', $udhariTotals['receivable'], 'text-pos', route('udhari.index')],
                            ['Payable', $udhariTotals['payable'], 'text-neg', route('udhari.index')],
                        ] as $i => [$label, $value, $class, $url])
                            <a href="{{ $url }}" class="px-4 py-3.5 transition-colors hover:bg-surface-2 sm:px-5 {{ $i % 2 ? 'border-l border-line' : '' }} {{ $i > 1 ? 'border-t border-line' : '' }}">
                                <span class="block text-xs text-fg-3">{{ $label }}</span>
                                <span class="num mt-0.5 block font-semibold {{ $class }}">@if ($value === null){{ $lowStockCount }}@else<x-money :value="$value" />@endif</span>
                            </a>
                        @endforeach
                    </div>
                </section>

                <section class="card" aria-labelledby="exports-heading">
                    <div class="card-head"><h2 id="exports-heading" class="card-title">Exports</h2><span class="caption">.xlsx</span></div>
                    <ul class="list">
                        @foreach ([
                            [route('transactions.export', $exportParams), 'Full business report', 'Ledger for ' . strtolower($rangeLabel) . ', plus stock & udhari sheets', 'table'],
                            [route('stock.export'), 'Stock report', 'Products, prices, quantities and value', 'box'],
                            [route('udhari.export'), 'Udhari report', 'Every party balance with totals', 'exchange'],
                        ] as [$href, $title, $body, $icon])
                            <li>
                                <a href="{{ $href }}" class="list-row list-row-link group">
                                    <span class="icon-tile icon-tile-neutral"><x-icon :name="$icon" class="h-4 w-4" /></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-sm font-medium text-fg">{{ $title }}</span>
                                        <span class="block truncate text-xs text-fg-3">{{ $body }}</span>
                                    </span>
                                    <x-icon name="download" class="h-4 w-4 text-fg-3 transition-colors group-hover:text-brand-fg" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
