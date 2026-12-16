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
        <x-page-header title="Reports" description="What you earned, where it went, and Excel files for your accountant." tone="coral" who="receipt">
            <x-slot:actions>
                <a href="{{ route('transactions.export', $exportParams) }}" class="btn btn-primary"><x-icon name="download" class="h-4 w-4" /> Download Excel</a>
            </x-slot:actions>
        </x-page-header>

        {{-- Period --}}
        <div class="mb-3 sm:mb-4">
            <div class="-mx-3 overflow-x-auto px-3 no-scrollbar sm:mx-0 sm:px-0">
                <div class="segmented !bg-surface" role="group" aria-label="Period">
                    @foreach (['today' => 'Today', 'month' => 'This month', 'all' => 'All time'] as $key => $label)
                        <a href="{{ route('reports.index', ['date' => $key]) }}" @if ($activeRange === $key) aria-current="true" @endif
                            class="segment {{ $activeRange === $key ? 'segment-active' : '' }}">{{ $label }}</a>
                    @endforeach
                    <button type="button" @click="showRange = !showRange" :aria-expanded="showRange" class="segment {{ $activeRange === 'custom' ? 'segment-active' : '' }}">
                        <x-icon name="calendar" class="h-3.5 w-3.5" /> {{ $activeRange === 'custom' ? $rangeLabel : 'Pick dates' }}
                    </button>
                </div>
            </div>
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

        <section class="stat-strip" aria-label="Summary for {{ $rangeLabel }}">
            <x-stat :label="$profit < 0 ? 'Net loss' : 'Net profit'" tone="iris"><span class="{{ $profit < 0 ? 'text-neg' : '' }}"><x-money :value="$profit" /></span><x-slot:note>{{ $rangeLabel }}</x-slot:note></x-stat>
            <x-stat label="Sales" tone="mint"><x-money :value="$income" /><x-slot:note>{{ $summary['salesCount'] }} {{ \Illuminate\Support\Str::plural('sale', $summary['salesCount']) }}</x-slot:note></x-stat>
            <x-stat label="Expenses" tone="coral"><x-money :value="$expense" /><x-slot:note>{{ $summary['count'] - $summary['salesCount'] }} {{ \Illuminate\Support\Str::plural('expense', $summary['count'] - $summary['salesCount']) }}</x-slot:note></x-stat>
            <x-stat label="Profit margin" tone="marigold">{{ $margin !== null ? str_replace('-', '−', $margin) . '%' : '—' }}<x-slot:note>Profit out of every ₹100 sold</x-slot:note></x-stat>
        </section>

        <section class="card mt-3 sm:mt-4" aria-labelledby="flow-heading">
            <div class="card-head flex-wrap">
                <div><h2 id="flow-heading" class="card-title">Cash flow</h2><p class="caption mt-0.5">Last 6 months</p></div>
                <div class="flex items-center gap-4 text-sm text-fg-2" aria-hidden="true">
                    <span class="flex items-center gap-2"><span class="dot bg-chart-pos"></span> Sales</span>
                    <span class="flex items-center gap-2"><span class="dot bg-chart-neg"></span> Expenses</span>
                </div>
            </div>
            <div class="px-4 pb-5 sm:px-6"><x-cashflow-chart :buckets="$trend" /></div>
        </section>

        <div class="mt-3 grid gap-3 sm:mt-4 sm:gap-4 xl:grid-cols-12">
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
                    <ul class="space-y-4 px-4 pb-5 sm:px-6">
                        @foreach ($expenseByCategory as $name => $amount)
                            <li>
                                <div class="mb-1.5 flex items-baseline justify-between gap-3 text-sm">
                                    <span class="truncate text-fg">{{ $name }}</span>
                                    <span class="num whitespace-nowrap font-medium text-fg"><x-money :value="$amount" /> <span class="ml-1 text-[0.8125rem] font-normal text-fg-3">{{ round($amount / $catTotal * 100) }}%</span></span>
                                </div>
                                <span class="bar"><i style="width: {{ max(2, $amount / $catMax * 100) }}%"></i></span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <x-empty who="coin" title="No expenses in this period" />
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
                <table class="table border-t border-line [&_td]:h-12">
                    <tbody>
                        <tr><td class="font-medium text-fg">Sales</td><td class="col-num font-medium text-fg"><x-money :value="$income" :decimals="2" /></td></tr>
                        @forelse ($expenseByCategory as $name => $amount)
                            <tr><td class="!pl-10 text-fg-2">{{ $name }}</td><td class="col-num text-fg-2">(<x-money :value="$amount" :decimals="2" />)</td></tr>
                        @empty
                            <tr><td class="!pl-10 text-fg-3">No expenses</td><td class="col-num text-fg-3">—</td></tr>
                        @endforelse
                        <tr><td class="font-medium text-fg">Total expenses</td><td class="col-num font-medium text-fg">(<x-money :value="$expense" :decimals="2" />)</td></tr>
                    </tbody>
                </table>
                <div class="card-foot flex items-center justify-between gap-3">
                    <span class="font-medium text-fg">{{ $profit < 0 ? 'Net loss' : 'Net profit' }}</span>
                    <span class="num text-2xl font-semibold tracking-[-0.045em] {{ $profit < 0 ? 'text-neg' : 'text-fg' }}"><x-money :value="$profit" :decimals="2" /></span>
                </div>
            </section>

            {{-- Snapshot + exports --}}
            <div class="grid min-w-0 content-start gap-3 sm:gap-4 md:grid-cols-2 xl:col-span-5 xl:grid-cols-1">
                <section class="card" aria-labelledby="snap-heading">
                    <div class="card-head"><h2 id="snap-heading" class="card-title">Business snapshot</h2><span class="caption">Right now</span></div>
                    <div class="grid grid-cols-2 border-t border-line">
                        @foreach ([
                            ['Stock value', $stockValue, 'text-fg', route('stock.index')],
                            ['Low-stock items', null, $lowStockCount ? 'text-warn' : 'text-fg', route('stock.index')],
                            ['Receivable', $udhariTotals['receivable'], 'text-pos', route('udhari.index')],
                            ['Payable', $udhariTotals['payable'], 'text-neg', route('udhari.index')],
                        ] as $i => [$label, $value, $class, $url])
                            <a href="{{ $url }}" class="px-4 py-3.5 transition-colors hover:bg-surface-2 sm:px-5 {{ $i % 2 ? 'border-l border-line' : '' }} {{ $i > 1 ? 'border-t border-line' : '' }}">
                                <span class="block text-[0.8125rem] text-fg-3">{{ $label }}</span>
                                <span class="num mt-0.5 block font-semibold {{ $class }}">@if ($value === null){{ $lowStockCount }}@else<x-money :value="$value" />@endif</span>
                            </a>
                        @endforeach
                    </div>
                </section>

                <section class="card" aria-labelledby="exports-heading">
                    <div class="card-head"><h2 id="exports-heading" class="card-title">Exports</h2><span class="caption">.xlsx</span></div>
                    <ul class="list border-t border-line">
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
                                        <span class="block truncate text-[0.8125rem] text-fg-3">{{ $body }}</span>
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
