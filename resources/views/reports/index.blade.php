<x-app-layout>
    <div x-data="{ period: 'all' }" class="animate-fade-up">
        <x-page-header title="Reports" subtitle="Download your books as clean, ready-to-share Excel workbooks." />

        <section class="hero-card" aria-labelledby="full-report-heading">
            <div class="flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-md">
                    <span class="mb-4 inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-white/10 ring-1 ring-inset ring-white/15">
                        <x-icon name="table" class="h-5 w-5" />
                    </span>
                    <h2 id="full-report-heading" class="text-xl font-bold tracking-tight sm:text-2xl">Full business report</h2>
                    <p class="mt-1.5 text-sm text-white/60">Sales &amp; expenses ledger plus Stock and Udhari sheets — all in one workbook.</p>
                </div>

                <div class="w-full lg:w-auto">
                    <p class="mb-2 text-2xs font-semibold uppercase tracking-[0.14em] text-white/50">Ledger period</p>
                    <div class="grid grid-cols-3 gap-1 rounded-2xl bg-white/[0.06] p-1 ring-1 ring-inset ring-white/10">
                        @foreach (['all' => 'All time', 'month' => 'This month', 'today' => 'Today'] as $key => $label)
                            <button type="button" @click="period = '{{ $key }}'"
                                :class="period === '{{ $key }}' ? 'bg-white text-ink-900 shadow-sm' : 'text-white/70 hover:text-white'"
                                class="min-h-[40px] rounded-xl px-3 text-xs font-semibold transition">{{ $label }}</button>
                        @endforeach
                    </div>
                    @foreach (['all', 'month', 'today'] as $key)
                        <a x-show="period === '{{ $key }}'" @if ($key !== 'all') x-cloak @endif
                            href="{{ route('transactions.export', ['date' => $key]) }}"
                            class="btn btn-lg btn-block mt-3 bg-white text-ink-900 hover:bg-ink-100">
                            <x-icon name="download" class="h-4 w-4" /> Download report
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            @foreach ([
                ['route' => 'stock.export', 'title' => 'Stock report', 'body' => 'Every product with cost and sell price, quantity and total stock value.', 'icon' => 'box', 'tone' => 'brand'],
                ['route' => 'udhari.export', 'title' => 'Udhari report', 'body' => "Every party's balance, plus total receivables and payables.", 'icon' => 'exchange', 'tone' => 'success'],
            ] as $report)
                <a href="{{ route($report['route']) }}" class="card card-pad group flex items-center gap-4 transition hover:shadow-card-hover">
                    <span class="tile tile-{{ $report['tone'] }} h-12 w-12 rounded-2xl"><x-icon :name="$report['icon']" /></span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-[0.95rem] font-bold text-ink-900 dark:text-white">{{ $report['title'] }}</span>
                        <span class="mt-0.5 block text-sm text-ink-500 dark:text-ink-400">{{ $report['body'] }}</span>
                    </span>
                    <span class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl bg-ink-100 text-ink-600 transition group-hover:bg-brand-600 group-hover:text-white dark:bg-white/[0.06] dark:text-ink-300">
                        <x-icon name="download" class="h-4 w-4" />
                    </span>
                </a>
            @endforeach
        </div>

        <div class="mt-6 flex items-start gap-3 rounded-2xl border border-dashed border-ink-200 p-4 text-sm text-ink-500 dark:border-white/10 dark:text-ink-400">
            <x-icon name="info" class="mt-0.5 h-4 w-4 text-ink-400" />
            <p>Need a custom date range or a single expense category? Set the filters on the
                <a href="{{ route('dashboard') }}" class="font-semibold text-brand-600 hover:underline dark:text-brand-400">Overview</a>
                and use Export there — the file matches exactly what you see.</p>
        </div>
    </div>
</x-app-layout>
