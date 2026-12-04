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

        $catTotal = max(1, $expenseByCategory->sum());
        $catMax = max(1, $expenseByCategory->max() ?? 0);
    @endphp

    <div x-data="{ showRange: {{ $hasCustomRange ? 'true' : 'false' }} }" class="animate-fade-in">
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

        {{-- Summary + 6-month cash flow --}}
        <section class="dark island" aria-label="Profit and loss summary for {{ $rangeLabel }}">
            <div class="grid lg:grid-cols-[minmax(0,20rem)_minmax(0,1fr)]">
                <div class="island-divider border-b p-5 sm:p-6 lg:border-b-0 lg:border-r">
                    <p class="kicker">{{ $profit < 0 ? 'Net loss' : 'Net profit' }} · {{ $rangeLabel }}</p>
                    <p class="num mt-3 text-[2.375rem] font-semibold leading-none tracking-[-0.035em] sm:text-[2.75rem] {{ $profit < 0 ? 'text-neg' : 'text-fg' }}"><x-money :value="$profit" /></p>
                    <p class="mt-2 text-xs text-fg-3">{{ $summary['count'] }} {{ \Illuminate\Support\Str::plural('transaction', $summary['count']) }} in this period</p>
                    <dl class="mt-6 space-y-3.5 text-sm">
                        <div class="flex items-center justify-between gap-3">
                            <dt class="flex items-center gap-2 text-fg-2"><span class="h-2 w-2 rounded-sm bg-chart-pos"></span> Sales</dt>
                            <dd class="num font-medium text-fg"><x-money :value="$income" /> <span class="ml-1 text-xs font-normal text-fg-3">{{ $summary['salesCount'] }}</span></dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="flex items-center gap-2 text-fg-2"><span class="h-2 w-2 rounded-sm bg-chart-neg"></span> Expenses</dt>
                            <dd class="num font-medium text-fg"><x-money :value="$expense" /></dd>
                        </div>
                        <div class="island-divider flex items-center justify-between gap-3 border-t pt-3.5">
                            <dt class="text-fg-2">Profit margin</dt>
                            <dd class="num font-medium {{ $margin !== null && $margin < 0 ? 'text-neg' : 'text-fg' }}">{{ $margin !== null ? $margin . '%' : '—' }}</dd>
                        </div>
                    </dl>
                </div>
                <div class="p-5 sm:p-6">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="card-title">Cash flow</h2>
                            <p class="text-xs text-fg-3">Last 6 months, by month</p>
                        </div>
                        <div class="flex items-center gap-3 text-xs text-fg-2" aria-hidden="true">
                            <span class="flex items-center gap-1.5"><span class="h-2 w-2 rounded-sm bg-chart-pos"></span> Sales</span>
                            <span class="flex items-center gap-1.5"><span class="h-2 w-2 rounded-sm bg-chart-neg"></span> Expenses</span>
                        </div>
                    </div>
                    <x-cashflow-chart :buckets="$trend" />
                </div>
            </div>
        </section>

        <div class="mt-4 grid gap-4 lg:mt-6 lg:gap-6 xl:grid-cols-12">
            {{-- Monthly table (exact values behind the chart) --}}
            <section class="card overflow-hidden xl:col-span-7" aria-labelledby="monthly-heading">
                <div class="card-head">
                    <div>
                        <h2 id="monthly-heading" class="card-title">Monthly breakdown</h2>
                        <p class="caption">Last 6 months</p>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="table [&_td]:h-11">
                        <thead><tr><th scope="col">Month</th><th scope="col" class="text-right">Sales</th><th scope="col" class="text-right">Expenses</th><th scope="col" class="text-right">Net</th></tr></thead>
                        <tbody>
                            @foreach ($trend->reverse() as $m)
                                @php $net = $m['sales'] - $m['expenses']; @endphp
                                <tr>
                                    <td class="text-fg"><span class="sm:hidden">{{ $m['label'] }}</span><span class="hidden sm:inline">{{ $m['full'] }}</span></td>
                                    <td class="col-num text-fg-2"><x-money :value="$m['sales']" /></td>
                                    <td class="col-num text-fg-2"><x-money :value="$m['expenses']" /></td>
                                    <td class="col-num font-medium {{ $net < 0 ? 'text-neg' : ($net > 0 ? 'text-pos' : 'text-fg-3') }}">{{ $net > 0 ? '+' : '' }}<x-money :value="$net" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Expense breakdown --}}
            <section class="card overflow-hidden xl:col-span-5" aria-labelledby="cat-heading">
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
            <div class="grid min-w-0 content-start gap-4 md:grid-cols-2 lg:gap-6 xl:col-span-5 xl:grid-cols-1">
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
