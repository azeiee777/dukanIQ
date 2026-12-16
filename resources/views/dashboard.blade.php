<x-app-layout>
    @php
        $expenseCategories = ['Rent', 'Inventory', 'Utilities', 'Salary', 'Other'];
        $defaultFormDate = now()->format('Y-m-d');
        $editingTransaction = null;

        if (old('form_mode') === 'edit' && old('transaction_id')) {
            $editingTransaction = $transactions->firstWhere('id', (int) old('transaction_id'));
        }

        $initialForm = [
            'mode' => old('form_mode', 'create'),
            'id' => old('transaction_id'),
            'type' => old('type', $editingTransaction?->type ?? 'sale'),
            'amount' => old('amount', $editingTransaction ? (string) $editingTransaction->amount : ''),
            'date' => old('date', $editingTransaction?->date?->format('Y-m-d') ?? $defaultFormDate),
            'description' => old('description', $editingTransaction?->description ?? ''),
            'category' => old('category', $editingTransaction?->category ?? 'Sales'),
            'product_id' => old('product_id', $editingTransaction?->product_id ?? ''),
            'quantity' => old('quantity', $editingTransaction?->quantity ? (string) $editingTransaction->quantity : ''),
        ];

        if (($initialForm['type'] ?? 'sale') === 'sale') {
            $initialForm['category'] = 'Sales';
        } elseif (!in_array($initialForm['category'], $expenseCategories, true)) {
            $initialForm['category'] = $expenseCategories[0];
        }

        // Which period is actually applied (DashboardController defaults to the
        // current month; TransactionService treats unknown values as all-time).
        $hasCustomRange = request('start_date') && request('end_date');
        $activeRange = $hasCustomRange ? 'custom' : (in_array($currentFilters['date'], ['today', 'month'], true) ? $currentFilters['date'] : 'all');
        // Exports must match what's on screen, including the default period.
        $exportParams = $hasCustomRange ? request()->all() : array_merge(request()->all(), ['date' => $currentFilters['date']]);
        $rangeLabel = match ($activeRange) {
            'custom' => \Carbon\Carbon::parse(request('start_date'))->format('d M Y') . ' – ' . \Carbon\Carbon::parse(request('end_date'))->format('d M Y'),
            'today' => 'Today',
            'month' => now()->format('F Y'),
            default => 'All time',
        };

        $income = (float) $stats['income'];
        $expense = (float) $stats['expense'];
        $profit = (float) $stats['profit'];
        $margin = $income > 0 ? round(($profit / $income) * 100) : null;

        $sales = $transactions->where('type', 'sale');
        $expenses = $transactions->where('type', 'expense');
        $avgSale = $sales->count() ? $income / $sales->count() : 0;
        $topCategory = $expenses->groupBy('category')->map->sum('amount')->sortDesc()->keys()->first();

        $udhariNet = (float) ($position['receivable'] - $position['payable']);
        $lowStockItems = $products->filter(fn ($p) => $p->isLowStock())->sortBy('quantity')->take(5);

        $firstName = \Illuminate\Support\Str::of(Auth::user()->name)->trim()->explode(' ')->first();
        $category = request('category', 'all');
        $headline = match (true) {
            $currentFilters['type'] !== 'all' => 'Showing ' . ($currentFilters['type'] === 'sale' ? 'income' : 'expenses') . ' only.',
            $income <= 0 && $expense <= 0 => 'Nothing recorded for this period yet.',
            $profit > 0 => 'You are in profit.',
            $profit < 0 => 'You have spent more than you sold.',
            default => 'You are breaking even.',
        };

        // Only the newest rows are printed; every total above still covers all of them.
        $show = min(5000, max(50, (int) request('show', 50)));
        $visible = $transactions->take($show);
        $groups = $visible->groupBy(fn ($t) => \Carbon\Carbon::parse($t->date)->format('Y-m-d'));
        $entries = $visible->mapWithKeys(fn ($t) => [$t->id => [
            'id' => $t->id,
            'type' => $t->type,
            'amount' => (string) $t->amount,
            'date' => \Carbon\Carbon::parse($t->date)->format('Y-m-d'),
            'description' => $t->description,
            'category' => $t->category,
            'product_id' => $t->product_id,
            'quantity' => $t->quantity,
        ]]);    @endphp

    <script nonce="{{ Vite::cspNonce() }}">
        function businessPosition(config) {
            return {
                includeStock: localStorage.getItem('dukaniq_include_stock') !== '0',
                includeUdhari: localStorage.getItem('dukaniq_include_udhari') !== '0',
                cashProfit: config.cashProfit,
                stockValue: config.stockValue,
                udhariNet: config.udhariNet,
                persist() {
                    localStorage.setItem('dukaniq_include_stock', this.includeStock ? '1' : '0');
                    localStorage.setItem('dukaniq_include_udhari', this.includeUdhari ? '1' : '0');
                },
                totalWorth() {
                    let total = this.cashProfit;
                    if (this.includeStock) total += this.stockValue;
                    if (this.includeUdhari) total += this.udhariNet;
                    return total;
                },
                formatCurrency(value) {
                    const sign = value < 0 ? '−' : '';
                    const abs = Math.abs(value);
                    const decimals = Math.round(abs * 100) % 100 === 0 ? 0 : 2;
                    return sign + '₹' + abs.toLocaleString('en-IN', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
                },
            };
        }

        function transactionDashboard(config) {
            return {
                showModal: config.openModal,
                showDateFilters: config.showDateFilters,
                createUrl: config.createUrl,
                transactionBaseUrl: config.transactionBaseUrl,
                expenseCategories: config.expenseCategories,
                products: config.products,
                entries: config.entries,
                defaultDate: config.defaultDate,
                form: { ...config.defaultForm },
                submitting: false,
                init() {
                    this.syncCategoryWithType();
                },
                openCreateModal() {
                    this.form = {
                        mode: 'create',
                        id: null,
                        type: 'sale',
                        amount: '',
                        date: this.defaultDate,
                        description: '',
                        category: 'Sales',
                        product_id: '',
                        quantity: '',
                    };

                    this.submitting = false;
                    this.showModal = true;
                },
                openEditModal(transaction) {
                    this.form = {
                        mode: 'edit',
                        id: transaction.id,
                        type: transaction.type,
                        amount: transaction.amount,
                        date: transaction.date,
                        description: transaction.description,
                        category: transaction.category || (transaction.type === 'expense' ? this.expenseCategories[0] : 'Sales'),
                        product_id: transaction.product_id ?? '',
                        quantity: transaction.quantity ? String(transaction.quantity) : '',
                    };

                    this.syncCategoryWithType();
                    this.submitting = false;
                    this.showModal = true;
                },
                edit(id) {
                    this.openEditModal(this.entries[id]);
                },
                remove(id) {
                    this.form.id = id;
                    this.$nextTick(() => {
                        const form = this.$refs.deleteEntry;
                        form.dataset.confirm = `“${this.entries[id].description}” will be permanently deleted.`;
                        form.requestSubmit();
                    });
                },
                closeModal() {
                    this.showModal = false;
                },
                setType(type) {
                    this.form.type = type;
                    this.syncCategoryWithType();
                },
                syncCategoryWithType() {
                    if (this.form.type === 'sale') {
                        this.form.category = 'Sales';
                        return;
                    }

                    this.form.product_id = '';
                    this.form.quantity = '';

                    if (!this.expenseCategories.includes(this.form.category)) {
                        this.form.category = this.expenseCategories[0];
                    }
                },
                selectedProduct() {
                    return this.products.find((p) => String(p.id) === String(this.form.product_id)) ?? null;
                },
                onProductChange() {
                    const product = this.selectedProduct();

                    if (!product) {
                        this.form.quantity = '';
                        return;
                    }

                    this.form.quantity = this.form.quantity || '1';
                    this.recalculateAmount();
                },
                stepQuantity(delta) {
                    const product = this.selectedProduct();
                    let next = parseInt(this.form.quantity || 0, 10) + delta;
                    if (next < 1) next = 1;
                    if (product && product.quantity > 0 && next > product.quantity) next = product.quantity;
                    this.form.quantity = String(next);
                    this.recalculateAmount();
                },
                recalculateAmount() {
                    const product = this.selectedProduct();

                    if (!product || !this.form.quantity) {
                        return;
                    }

                    this.form.amount = (parseFloat(product.sell_price) * parseInt(this.form.quantity || 0, 10)).toFixed(2);
                },
                formAction() {
                    return this.form.mode === 'edit' && this.form.id
                        ? `${this.transactionBaseUrl}/${this.form.id}`
                        : this.createUrl;
                },
                deleteAction() {
                    return `${this.transactionBaseUrl}/${this.form.id}`;
                },
                modalTitle() {
                    return this.form.mode === 'edit' ? 'Edit entry' : 'New entry';
                },
                submitLabel() {
                    return this.form.mode === 'edit' ? 'Update entry' : 'Save entry';
                },
            };
        }
    </script>

    <div x-data="transactionDashboard({
        openModal: {{ $errors->any() || request()->boolean('new') ? 'true' : 'false' }},
        showDateFilters: {{ $hasCustomRange ? 'true' : 'false' }},
        createUrl: {{ \Illuminate\Support\Js::from(route('transactions.store')) }},
        transactionBaseUrl: {{ \Illuminate\Support\Js::from(url('/transactions')) }},
        expenseCategories: {{ \Illuminate\Support\Js::from($expenseCategories) }},
        products: {{ \Illuminate\Support\Js::from($products->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'sell_price' => (string) $p->sell_price, 'quantity' => $p->quantity])) }},
        entries: {{ \Illuminate\Support\Js::from($entries) }},
        defaultDate: {{ \Illuminate\Support\Js::from($defaultFormDate) }},
        defaultForm: {{ \Illuminate\Support\Js::from($initialForm) }}
    })" x-init="init()" x-on:keydown.escape.window="closeModal()" x-on:new-entry.window="openCreateModal()" data-entry-host class="animate-fade-in">

        <x-page-header :title="'Hello, ' . $firstName" :description="now()->format('l, j F') . '. ' . $headline" tone="iris" who="coin">
            <x-slot:actions>
                <button type="button" @click="openCreateModal()" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" stroke="2.4" /> New entry</button>
                <a href="{{ route('transactions.export', $exportParams) }}" class="btn btn-secondary"><x-icon name="download" class="h-4 w-4" /> Excel</a>
            </x-slot:actions>
        </x-page-header>

        <div class="-mx-3 mb-3 overflow-x-auto px-3 no-scrollbar sm:mx-0 sm:mb-4 sm:px-0">
            <div class="segmented !bg-surface" role="group" aria-label="Period">
                @foreach (['today' => 'Today', 'month' => 'This month', 'all' => 'All time'] as $key => $label)
                    <a href="{{ route('dashboard', ['date' => $key, 'type' => request('type'), 'category' => request('category')]) }}" @if ($activeRange === $key) aria-current="true" @endif
                        class="segment {{ $activeRange === $key ? 'segment-active' : '' }}">{{ $label }}</a>
                @endforeach
                <button type="button" @click="showDateFilters = !showDateFilters" :aria-expanded="showDateFilters" class="segment {{ $activeRange === 'custom' ? 'segment-active' : '' }}">
                    <x-icon name="calendar" class="h-4 w-4" /> {{ $activeRange === 'custom' ? $rangeLabel : 'Pick dates' }}
                </button>
            </div>
        </div>

        <div x-show="showDateFilters" x-cloak
            x-transition:enter="transition duration-200 ease-out-expo" x-transition:enter-start="-translate-y-1 opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
            class="card card-body mb-5">
            <form method="GET" action="{{ route('dashboard') }}" class="grid grid-cols-2 gap-3 sm:grid-cols-[minmax(0,12rem)_minmax(0,12rem)_auto] sm:items-end">
                <input type="hidden" name="type" value="{{ request('type', 'all') }}">
                <input type="hidden" name="category" value="{{ request('category', 'all') }}">
                <div>
                    <label for="start_date" class="label">From</label>
                    <input id="start_date" type="date" name="start_date" value="{{ request('start_date') }}" required class="input">
                </div>
                <div>
                    <label for="end_date" class="label">To</label>
                    <input id="end_date" type="date" name="end_date" value="{{ request('end_date') }}" required class="input">
                </div>
                <div class="col-span-2 flex gap-2 sm:col-span-1">
                    <button type="submit" class="btn btn-primary flex-1 sm:flex-none">Apply range</button>
                    @if (request('start_date') || request('end_date'))
                        <a href="{{ route('dashboard', ['type' => request('type'), 'category' => request('category')]) }}" class="btn btn-tertiary">Clear</a>
                    @endif
                </div>
            </form>
        </div>

        <section class="stat-strip" aria-label="Key numbers for {{ $rangeLabel }}">
            <x-stat :label="$profit < 0 ? 'Net loss' : 'Net profit'" tone="iris">
                <x-slot:aside><x-delta :current="$profit" :previous="$previous['profit'] ?? null" /></x-slot:aside>
                <span class="{{ $profit < 0 ? 'text-neg' : '' }}"><x-money :value="$profit" /></span>
                <x-slot:note>{{ $previous['label'] ?? 'Sales minus expenses' }}</x-slot:note>
            </x-stat>
            <x-stat label="Money in" tone="mint">
                <x-slot:aside><x-delta :current="$income" :previous="$previous['income'] ?? null" /></x-slot:aside>
                <x-money :value="$income" />
                <x-slot:note>{{ $sales->count() }} {{ \Illuminate\Support\Str::plural('sale', $sales->count()) }}@if ($sales->count()), <x-money :value="$avgSale" /> each on average @endif</x-slot:note>
            </x-stat>
            <x-stat label="Money out" tone="coral">
                <x-slot:aside><x-delta :current="$expense" :previous="$previous['expense'] ?? null" :invert="true" /></x-slot:aside>
                <x-money :value="$expense" />
                <x-slot:note>{{ $expenses->count() }} {{ \Illuminate\Support\Str::plural('expense', $expenses->count()) }}@if ($topCategory), mostly {{ \Illuminate\Support\Str::lower($topCategory) }} @endif</x-slot:note>
            </x-stat>
            <x-stat label="Profit margin" tone="marigold">
                {{ $margin !== null ? str_replace('-', '−', $margin) . '%' : '—' }}
                <x-slot:note>{{ $income > 0 ? 'Costs are ' . number_format($expense / $income * 100) . '% of sales' : 'No sales in this period' }}</x-slot:note>
            </x-stat>
        </section>

        <div class="mt-3 grid gap-3 sm:mt-4 sm:gap-4 xl:grid-cols-12">
            {{-- Cash flow --}}
            <section class="card xl:col-span-8" aria-labelledby="flow-heading">
                <div class="card-head flex-wrap">
                    <div>
                        <h2 id="flow-heading" class="card-title">Cash flow</h2>
                        <p class="caption mt-0.5">{{ $cashflow['title'] }}{{ $cashflow['daily'] ? ', day by day' : ', month by month' }}</p>
                    </div>
                    <div class="flex items-center gap-4 text-sm text-fg-2" aria-hidden="true">
                        <span class="flex items-center gap-2"><span class="dot bg-chart-pos"></span> In</span>
                        <span class="flex items-center gap-2"><span class="dot bg-chart-neg"></span> Out</span>
                    </div>
                </div>
                <div class="px-4 pb-5 sm:px-6"><x-cashflow-chart :buckets="$cashflow['buckets']" /></div>
            </section>

            <section x-data="businessPosition({
                    cashProfit: {{ \Illuminate\Support\Js::from($profit) }},
                    stockValue: {{ \Illuminate\Support\Js::from((float) $position['stockValue']) }},
                    udhariNet: {{ \Illuminate\Support\Js::from($udhariNet) }}
                })" class="card flex flex-col xl:col-span-4" aria-labelledby="worth-heading">
                <div class="card-head">
                    <h2 id="worth-heading" class="card-title ">Business worth</h2>
                    <span class="caption">{{ $rangeLabel }}</span>
                </div>

                <div class="px-4 pb-4 sm:px-6">
                    <div class="flex min-h-[2.75rem] items-center justify-between gap-3">
                        <span class="text-fg-2">Cash profit</span>
                        <span class="num font-medium {{ $profit < 0 ? 'text-neg' : 'text-fg' }}"><x-money :value="$profit" /></span>
                    </div>
                    <label class="flex min-h-[2.75rem] cursor-pointer items-center justify-between gap-3 transition-opacity" :class="includeStock ? '' : 'opacity-45'">
                        <span class="flex items-center gap-2.5 text-fg-2">
                            <input type="checkbox" x-model="includeStock" @change="persist()" class="peer sr-only" aria-label="Include stock value">
                            <span class="switch"><span class="switch-thumb"></span></span>
                            <a href="{{ route('stock.index') }}" class="hover:text-fg" @click.stop>Stock value</a>
                        </span>
                        <span class="num font-medium text-fg">+<x-money :value="$position['stockValue']" /></span>
                    </label>
                    <label class="flex min-h-[2.75rem] cursor-pointer items-center justify-between gap-3 transition-opacity" :class="includeUdhari ? '' : 'opacity-45'">
                        <span class="flex items-center gap-2.5 text-fg-2">
                            <input type="checkbox" x-model="includeUdhari" @change="persist()" class="peer sr-only" aria-label="Include udhari">
                            <span class="switch"><span class="switch-thumb"></span></span>
                            <a href="{{ route('udhari.index') }}" class="hover:text-fg" @click.stop>Udhari receivable</a>
                        </span>
                        <span class="num font-medium text-pos">+<x-money :value="$position['receivable']" /></span>
                    </label>
                    <div class="flex min-h-[2.75rem] items-center justify-between gap-3 pl-[3.4rem] transition-opacity" :class="includeUdhari ? '' : 'opacity-45'">
                        <span class="text-fg-2">Udhari payable</span>
                        <span class="num font-medium text-neg">−<x-money :value="$position['payable']" /></span>
                    </div>
                </div>
                <div class="card-foot mt-auto flex items-center justify-between gap-3">
                    <span class="font-medium text-fg">Worth in total</span>
                    <span class="num text-2xl font-semibold tracking-[-0.045em]" :class="totalWorth() < 0 ? 'text-neg' : 'text-fg'" x-text="formatCurrency(totalWorth())"><x-money :value="$profit" /></span>
                </div>
            </section>

            {{-- Transactions --}}
            <section class="card overflow-hidden md:overflow-visible xl:col-span-8" aria-labelledby="tx-heading">
                <div class="card-head flex-wrap">
                    <div>
                        <h2 id="tx-heading" class="card-title">Transactions</h2>
                        <p class="text-[0.8125rem] text-fg-3">{{ count($transactions) }} {{ \Illuminate\Support\Str::plural('entry', count($transactions)) }}@if ($sales->count()) · avg sale <x-money :value="$avgSale" />@endif</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <div class="segmented" role="tablist" aria-label="Transaction type">
                            @foreach (['all' => 'All', 'sale' => 'Income', 'expense' => 'Expenses'] as $key => $label)
                                <a href="{{ route('dashboard', array_merge(request()->except(['type', 'category', 'new']), ['type' => $key])) }}" role="tab"
                                    aria-selected="{{ $currentFilters['type'] === $key ? 'true' : 'false' }}"
                                    class="segment {{ $currentFilters['type'] === $key ? 'segment-active' : '' }}">
                                    @if ($key === 'sale')<span class="dot bg-chart-pos"></span>@endif
                                    @if ($key === 'expense')<span class="dot bg-chart-neg"></span>@endif
                                    {{ $label }}
                                </a>
                            @endforeach
                        </div>
                        @if ($currentFilters['type'] === 'expense')
                            <x-dropdown width="w-44">
                                <x-slot:trigger>
                                    <button type="button" class="btn btn-secondary btn-sm">
                                        {{ $category === 'all' ? 'All categories' : $category }}
                                        <x-icon name="chevron-down" class="h-3.5 w-3.5 text-fg-3" />
                                    </button>
                                </x-slot:trigger>
                                @foreach (array_merge(['all'], $expenseCategories) as $cat)
                                    <a href="{{ route('dashboard', array_merge(request()->except(['category', 'new']), ['category' => $cat])) }}" class="menu-item justify-between">
                                        {{ $cat === 'all' ? 'All categories' : $cat }}
                                        @if ($category === $cat)<x-icon name="check" class="h-4 w-4 text-brand-fg" />@endif
                                    </a>
                                @endforeach
                            </x-dropdown>
                        @endif
                    </div>
                </div>

                @if ($transactions->count())
                    {{-- Desktop / tablet: table --}}
                    <div class="table-wrap hidden md:block">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th scope="col" class="w-[7.5rem]">Date</th>
                                    <th scope="col">Description</th>
                                    <th scope="col" class="w-28">Category</th>
                                    <th scope="col" class="w-32 text-right">Amount</th>
                                    <th scope="col" class="w-12"><span class="sr-only">Actions</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($visible as $t)
                                    @php $isSale = $t->type == 'sale'; $d = \Carbon\Carbon::parse($t->date); @endphp
                                    <tr class="cursor-pointer" @click="edit({{ $t->id }})">
                                        <td class="whitespace-nowrap text-fg-2">
                                            <span class="num">{{ $d->isToday() ? 'Today' : ($d->isYesterday() ? 'Yesterday' : $d->format('d M Y')) }}</span>
                                        </td>
                                        <td class="max-w-0">
                                            <div class="flex items-center gap-3">
                                                <span class="icon-tile {{ $isSale ? 'icon-tile-pos' : 'icon-tile-neg' }}" title="{{ $isSale ? 'Income' : 'Expense' }}">
                                                    <x-icon :name="$isSale ? 'arrow-in' : 'arrow-out'" class="h-3.5 w-3.5" stroke="2" />
                                                </span>
                                                <button type="button" class="truncate text-left font-medium text-fg">{{ $t->description }}</button>
                                                @if ($t->product_id && $t->quantity)
                                                    <span class="badge badge-brand flex-shrink-0"><x-icon name="box" class="h-3 w-3" />× {{ $t->quantity }}</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td><span class="badge badge-neutral">{{ $t->category }}</span></td>
                                        <td class="col-num whitespace-nowrap font-medium {{ $isSale ? 'text-pos' : 'text-fg' }}">
                                            {{ $isSale ? '+' : '−' }}<x-money :value="$t->amount" :decimals="fmod((float) $t->amount, 1) ? 2 : 0" />
                                        </td>
                                        <td class="text-right" @click.stop>
                                            <button type="button" class="btn btn-tertiary btn-sm btn-icon hover:!bg-neg-soft hover:!text-neg" title="Delete" aria-label="Delete {{ $t->description }}" @click="remove({{ $t->id }})"><x-icon name="trash" class="h-4 w-4" /></button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Phones: grouped list --}}
                    <div class="md:hidden">
                        @foreach ($groups as $day => $items)
                            @php
                                $dayDate = \Carbon\Carbon::parse($day);
                                $dayNet = $items->where('type', 'sale')->sum('amount') - $items->where('type', 'expense')->sum('amount');
                            @endphp
                            <div class="flex items-center justify-between border-b border-line bg-surface-2 px-4 py-2">
                                <span class="text-[0.8125rem] font-medium text-fg-2">{{ $dayDate->isToday() ? 'Today' : ($dayDate->isYesterday() ? 'Yesterday' : $dayDate->format('D, d M Y')) }}</span>
                                <span class="num text-[0.8125rem] font-medium {{ $dayNet >= 0 ? 'text-pos' : 'text-neg' }}">{{ $dayNet > 0 ? '+' : '' }}<x-money :value="$dayNet" /></span>
                            </div>
                            <div class="list border-b border-line last:border-b-0">
                                @foreach ($items as $t)
                                    @php $isSale = $t->type == 'sale'; @endphp
                                    <button type="button" @click="edit({{ $t->id }})" class="list-row list-row-link w-full text-left">
                                        <span class="icon-tile {{ $isSale ? 'icon-tile-pos' : 'icon-tile-neg' }}">
                                            <x-icon :name="$isSale ? 'arrow-in' : 'arrow-out'" class="h-4 w-4" stroke="2" />
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-sm font-medium text-fg">{{ $t->description }}</span>
                                            <span class="mt-0.5 flex items-center gap-1.5 text-[0.8125rem] text-fg-3">
                                                {{ $t->category }}
                                                @if ($t->product_id && $t->quantity) · × {{ $t->quantity }} @endif
                                            </span>
                                        </span>
                                        <span class="num whitespace-nowrap text-sm font-semibold {{ $isSale ? 'text-pos' : 'text-fg' }}">
                                            {{ $isSale ? '+' : '−' }}<x-money :value="$t->amount" :decimals="fmod((float) $t->amount, 1) ? 2 : 0" />
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                    @if ($transactions->count() > $show)
                        <div class="card-foot text-center">
                            <a href="{{ request()->fullUrlWithQuery(['show' => $show + 200, 'new' => null]) }}#tx-heading" class="btn btn-secondary btn-sm">Show more</a>
                            <span class="caption ml-2">{{ number_format($visible->count()) }} of {{ number_format($transactions->count()) }}</span>
                        </div>
                    @endif
                @else
                    <x-empty who="receipt" title="Nothing recorded here yet" body="Record a sale or expense, or pick a different period or filter.">
                        <button type="button" @click="openCreateModal()" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" stroke="2" /> New entry</button>
                    </x-empty>
                @endif
            </section>

            {{-- Right rail --}}
            <div class="grid min-w-0 content-start gap-3 sm:gap-4 md:grid-cols-2 xl:col-span-4 xl:grid-cols-1">
                @php
                    $byCategory = $expenses->groupBy('category')->map->sum('amount')->sortDesc();
                    $catTotal = max(1, $byCategory->sum());
                @endphp
                <section class="card" aria-labelledby="spend-heading">
                    <div class="card-head">
                        <h2 id="spend-heading" class="card-title">Where it went</h2>
                        <a href="{{ route('reports.index', $hasCustomRange ? ['start_date' => request('start_date'), 'end_date' => request('end_date')] : ['date' => $currentFilters['date']]) }}" class="btn btn-tertiary btn-sm -mr-1.5">Report <x-icon name="chevron-right" class="h-3.5 w-3.5" /></a>
                    </div>
                    @if ($byCategory->count())
                        <ul class="space-y-4 px-4 pb-5 sm:px-6">
                            @foreach ($byCategory->take(5) as $name => $amount)
                                <li>
                                    <div class="mb-1 flex items-baseline justify-between gap-3 text-sm">
                                        <span class="truncate text-fg-2">{{ $name }}</span>
                                        <span class="num font-medium text-fg"><x-money :value="$amount" /><span class="ml-1.5 text-[0.8125rem] font-normal text-fg-3">{{ round($amount / $catTotal * 100) }}%</span></span>
                                    </div>
                                    <span class="bar"><i style="width: {{ max(2, $amount / $byCategory->max() * 100) }}%"></i></span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="px-4 pb-5 text-fg-2 sm:px-6">No expenses in this period.</p>
                    @endif
                </section>

                <section class="card" aria-labelledby="low-heading">
                    <div class="card-head">
                        <h2 id="low-heading" class="card-title">Running low</h2>
                        <a href="{{ route('stock.index') }}" class="btn btn-tertiary btn-sm -mr-1.5">View all <x-icon name="chevron-right" class="h-3.5 w-3.5" /></a>
                    </div>
                    @if ($lowStockItems->count())
                        <ul class="list border-t border-line">
                            @foreach ($lowStockItems as $item)
                                <li class="flex items-center justify-between gap-3 px-4 py-3 sm:px-6">
                                    <span class="truncate text-sm text-fg">{{ $item->name }}</span>
                                    <span class="badge badge-warn num">{{ $item->quantity }} left</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="flex items-center gap-2 px-4 pb-5 text-fg-2 sm:px-6">
                            <x-icon name="check-circle" class="h-4 w-4 text-pos" /> Everything is well stocked.
                        </p>
                    @endif
                </section>
            </div>
        </div>


        {{-- Add / edit entry --}}
        <x-sheet show="showModal" close="closeModal()" title-text="modalTitle()" title="Entry">
            @if ($errors->any())
                <div class="alert alert-neg mb-5">
                    <x-icon name="alert-circle" class="mt-0.5 h-4 w-4" />
                    <div>
                        <p class="font-medium">Please fix the following and try again.</p>
                        <ul class="mt-1 list-disc space-y-0.5 pl-4">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            <form x-bind:action="formAction()" method="POST" class="space-y-4" @submit="submitting = true">
                @csrf
                <template x-if="form.mode === 'edit'">
                    <input type="hidden" name="_method" value="PUT">
                </template>
                <input type="hidden" name="form_mode" :value="form.mode">
                <input type="hidden" name="transaction_id" :value="form.id ?? ''">
                <input type="hidden" name="type" x-model="form.type">
                <input type="hidden" name="category" :value="form.type === 'sale' ? 'Sales' : form.category">
                <input type="hidden" name="product_id" :value="form.type === 'sale' ? form.product_id : ''">
                <input type="hidden" name="quantity" :value="form.type === 'sale' && form.product_id ? form.quantity : ''">

                <div class="segmented flex w-full" role="radiogroup" aria-label="Entry type">
                    <button type="button" role="radio" @click="setType('sale')" :aria-checked="form.type === 'sale'"
                        :class="form.type === 'sale' ? 'segment-active !bg-[#0b7a54] !text-white' : ''" class="segment flex-1">
                        <x-icon name="arrow-in" class="h-4 w-4" stroke="2" /> Income
                    </button>
                    <button type="button" role="radio" @click="setType('expense')" :aria-checked="form.type === 'expense'"
                        :class="form.type === 'expense' ? 'segment-active !bg-[#c32a1f] !text-white' : ''" class="segment flex-1">
                        <x-icon name="arrow-out" class="h-4 w-4" stroke="2" /> Expense
                    </button>
                </div>

                <div>
                    <label for="entry-amount" class="label">Amount</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xl font-medium text-fg-3">₹</span>
                        <input id="entry-amount" type="number" name="amount" x-model="form.amount" required step="0.01" inputmode="decimal" placeholder="0" class="input input-amount">
                    </div>
                </div>

                <div x-show="form.type === 'sale' && products.length > 0" x-transition.opacity class="space-y-3 rounded-lg border border-line bg-surface-2 p-3">
                    <div>
                        <label for="entry-product" class="label">Sold from stock <span class="optional">(optional)</span></label>
                        <select id="entry-product" x-model="form.product_id" @change="onProductChange()" class="select">
                            <option value="">Not linked to a product</option>
                            <template x-for="product in products" :key="product.id">
                                <option :value="product.id" x-text="`${product.name} · ${product.quantity} in stock`"></option>
                            </template>
                        </select>
                    </div>
                    <div x-show="form.product_id" x-transition.opacity>
                        <label for="entry-qty" class="label">Quantity sold</label>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="stepQuantity(-1)" class="btn btn-secondary btn-icon" aria-label="Decrease quantity"><x-icon name="minus" class="h-4 w-4" /></button>
                            <input id="entry-qty" type="number" x-model="form.quantity" @input="recalculateAmount()" min="1" step="1" inputmode="numeric"
                                :max="selectedProduct() ? selectedProduct().quantity : null" class="input num text-center font-semibold">
                            <button type="button" @click="stepQuantity(1)" class="btn btn-secondary btn-icon" aria-label="Increase quantity"><x-icon name="plus" class="h-4 w-4" /></button>
                        </div>
                        <p class="hint" x-show="selectedProduct()" x-text="selectedProduct() ? `₹${selectedProduct().sell_price} each — amount updates automatically` : ''"></p>
                    </div>
                </div>

                <div>
                    <label for="entry-description" class="label">Description</label>
                    <input id="entry-description" type="text" name="description" x-model="form.description" required autocomplete="off"
                        :placeholder="form.type === 'sale' ? 'e.g. Counter sale' : 'e.g. Electricity bill'" class="input">
                </div>

                <div x-show="form.type === 'expense'" x-transition.opacity>
                    <span class="label">Category</span>
                    <div class="flex flex-wrap gap-1.5" role="radiogroup" aria-label="Expense category">
                        <template x-for="cat in expenseCategories" :key="cat">
                            <button type="button" role="radio" @click="form.category = cat" :aria-checked="form.category === cat"
                                :class="form.category === cat ? '!border-brand !bg-brand-soft !text-brand-fg' : ''" class="btn btn-secondary btn-sm" x-text="cat"></button>
                        </template>
                    </div>
                </div>

                <div>
                    <label for="entry-date" class="label">Date</label>
                    <input id="entry-date" type="date" name="date" x-model="form.date" required class="input">
                </div>

                <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:items-center">
                    <button type="button" x-show="form.mode === 'edit' && form.id" class="btn btn-destructive-ghost sm:mr-auto"
                        @click="$refs.deleteEntry.requestSubmit()">
                        <x-icon name="trash" class="h-4 w-4" /> Delete
                    </button>
                    <button type="button" class="btn btn-secondary hidden sm:inline-flex" @click="closeModal()">Cancel</button>
                    <button type="submit" :disabled="submitting" class="btn btn-primary btn-lg">
                        <svg x-show="submitting" x-cloak class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        <span x-text="submitting ? 'Saving…' : submitLabel()">Save entry</span>
                    </button>
                </div>
            </form>

            <form x-ref="deleteEntry" method="POST" x-bind:action="deleteAction()" class="hidden"
                data-confirm="This entry will be permanently deleted." data-confirm-title="Delete this entry?">
                @csrf
                @method('DELETE')
            </form>
        </x-sheet>
    </div>
</x-app-layout>
