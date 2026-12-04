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
        $expenseShare = $income > 0 ? min(100, max(0, ($expense / $income) * 100)) : ($expense > 0 ? 100 : 0);

        $sales = $transactions->where('type', 'sale');
        $expenses = $transactions->where('type', 'expense');
        $avgSale = $sales->count() ? $income / $sales->count() : 0;
        $topCategory = $expenses->groupBy('category')->map->sum('amount')->sortDesc()->keys()->first();

        $udhariNet = (float) ($position['receivable'] - $position['payable']);
        $lowStockItems = $products->filter(fn ($p) => $p->isLowStock())->sortBy('quantity')->take(5);

        $groups = $transactions->groupBy(fn ($t) => \Carbon\Carbon::parse($t->date)->format('Y-m-d'));
        $firstName = \Illuminate\Support\Str::of(Auth::user()->name)->trim()->explode(' ')->first();
        $category = request('category', 'all');

        $editPayload = fn ($t) => \Illuminate\Support\Js::from([
            'id' => $t->id,
            'type' => $t->type,
            'amount' => (string) $t->amount,
            'date' => \Carbon\Carbon::parse($t->date)->format('Y-m-d'),
            'description' => $t->description,
            'category' => $t->category,
            'product_id' => $t->product_id,
            'quantity' => $t->quantity,
        ]);
    @endphp

    <script>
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
        openModal: {{ $errors->any() ? 'true' : 'false' }},
        showDateFilters: {{ $hasCustomRange ? 'true' : 'false' }},
        createUrl: {{ \Illuminate\Support\Js::from(route('transactions.store')) }},
        transactionBaseUrl: {{ \Illuminate\Support\Js::from(url('/transactions')) }},
        expenseCategories: {{ \Illuminate\Support\Js::from($expenseCategories) }},
        products: {{ \Illuminate\Support\Js::from($products->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'sell_price' => (string) $p->sell_price, 'quantity' => $p->quantity])) }},
        defaultDate: {{ \Illuminate\Support\Js::from($defaultFormDate) }},
        defaultForm: {{ \Illuminate\Support\Js::from($initialForm) }}
    })" x-init="init()" x-on:keydown.escape.window="closeModal()" class="animate-fade-in">

        {{-- Header: date, greeting, period and primary actions in one band --}}
        <header class="mb-6 flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
            <div>
                <p class="kicker">{{ now()->format('l, j F Y') }}</p>
                <h1 class="page-title mt-1.5">Welcome back, {{ $firstName }}</h1>
            </div>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <div class="-mx-4 overflow-x-auto px-4 no-scrollbar sm:mx-0 sm:px-0">
                    <div class="segmented" role="tablist" aria-label="Period">
                        @foreach (['today' => 'Today', 'month' => 'This month', 'all' => 'All time'] as $key => $label)
                            <a href="{{ route('dashboard', ['date' => $key, 'type' => request('type'), 'category' => request('category')]) }}" role="tab"
                                aria-selected="{{ $activeRange === $key ? 'true' : 'false' }}"
                                class="segment {{ $activeRange === $key ? 'segment-active' : '' }}">{{ $label }}</a>
                        @endforeach
                        <button type="button" role="tab" @click="showDateFilters = !showDateFilters" :aria-expanded="showDateFilters"
                            class="segment {{ $activeRange === 'custom' ? 'segment-active' : '' }}">
                            <x-icon name="calendar" class="h-3.5 w-3.5" />
                            {{ $activeRange === 'custom' ? $rangeLabel : 'Custom' }}
                        </button>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('transactions.export', $exportParams) }}" class="btn btn-secondary flex-1 sm:flex-none">
                        <x-icon name="download" class="h-4 w-4" /> Export
                    </a>
                    <button type="button" @click="openCreateModal()" class="btn btn-primary hidden sm:inline-flex">
                        <x-icon name="plus" class="h-4 w-4" stroke="2" /> New entry
                    </button>
                </div>
            </div>
        </header>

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

        {{-- Hero: the one view of money that matters, with context --}}
        <section class="dark island" aria-label="Performance for {{ $rangeLabel }}">
            <div class="grid lg:grid-cols-[minmax(0,20rem)_minmax(0,1fr)]">
                <div class="island-divider border-b p-5 sm:p-6 lg:border-b-0 lg:border-r">
                    <p class="kicker">{{ $profit < 0 ? 'Net loss' : 'Net profit' }} · {{ $rangeLabel }}</p>
                    <div class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-2">
                        <p class="num text-[2.375rem] font-semibold leading-none tracking-[-0.035em] sm:text-[2.75rem] {{ $profit < 0 ? 'text-neg' : 'text-fg' }}">
                            <x-money :value="$profit" />
                        </p>
                        <x-delta :current="$profit" :previous="$previous['profit'] ?? null" />
                    </div>
                    <p class="mt-2 text-xs text-fg-3">{{ $previous['label'] ?? 'Sales minus expenses, all time' }}</p>

                    <dl class="mt-6 space-y-3.5 text-sm">
                        <div class="flex items-center justify-between gap-3">
                            <dt class="flex items-center gap-2 text-fg-2"><span class="h-2 w-2 rounded-sm bg-chart-pos"></span> Money in</dt>
                            <dd class="flex items-center gap-2"><x-delta :current="$income" :previous="$previous['income'] ?? null" /><span class="num font-medium text-fg"><x-money :value="$income" /></span></dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="flex items-center gap-2 text-fg-2"><span class="h-2 w-2 rounded-sm bg-chart-neg"></span> Money out</dt>
                            <dd class="flex items-center gap-2"><x-delta :current="$expense" :previous="$previous['expense'] ?? null" :invert="true" /><span class="num font-medium text-fg"><x-money :value="$expense" /></span></dd>
                        </div>
                        <div class="island-divider flex items-center justify-between gap-3 border-t pt-3.5">
                            <dt class="text-fg-2">Profit margin</dt>
                            <dd class="num font-medium {{ $margin !== null && $margin < 0 ? 'text-neg' : 'text-fg' }}">{{ $margin !== null ? $margin . '%' : '—' }}</dd>
                        </div>
                    </dl>
                    <p class="mt-2 text-xs text-fg-3">
                        @if ($income > 0)
                            Costs are {{ number_format($expense / $income * 100) }}% of sales{{ $expense > $income ? ' — spending more than you sell' : '' }}.
                        @else
                            No sales recorded in this period yet.
                        @endif
                    </p>
                </div>

                <div class="p-5 sm:p-6">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="card-title">Cash flow</h2>
                            <p class="text-xs text-fg-3">{{ $cashflow['title'] }}{{ $cashflow['daily'] ? ', by day' : '' }}</p>
                        </div>
                        <div class="flex items-center gap-3 text-xs text-fg-2" aria-hidden="true">
                            <span class="flex items-center gap-1.5"><span class="h-2 w-2 rounded-sm bg-chart-pos"></span> In</span>
                            <span class="flex items-center gap-1.5"><span class="h-2 w-2 rounded-sm bg-chart-neg"></span> Out</span>
                        </div>
                    </div>
                    <x-cashflow-chart :buckets="$cashflow['buckets']" />
                </div>
            </div>
        </section>

        <div class="mt-4 grid gap-4 lg:mt-6 lg:gap-6 xl:grid-cols-12">
            {{-- Transactions --}}
            <section class="card overflow-hidden md:overflow-visible xl:col-span-8" aria-labelledby="tx-heading">
                <div class="card-head flex-wrap">
                    <div>
                        <h2 id="tx-heading" class="card-title">Transactions</h2>
                        <p class="text-xs text-fg-3">{{ count($transactions) }} {{ \Illuminate\Support\Str::plural('entry', count($transactions)) }}@if ($sales->count()) · avg sale <x-money :value="$avgSale" />@endif</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <div class="segmented" role="tablist" aria-label="Transaction type">
                            @foreach (['all' => 'All', 'sale' => 'Income', 'expense' => 'Expenses'] as $key => $label)
                                <a href="{{ route('dashboard', array_merge(request()->except(['type', 'category']), ['type' => $key])) }}" role="tab"
                                    aria-selected="{{ $currentFilters['type'] === $key ? 'true' : 'false' }}"
                                    class="segment h-7 px-2.5 text-xs {{ $currentFilters['type'] === $key ? 'segment-active' : '' }}">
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
                                    <a href="{{ route('dashboard', array_merge(request()->except('category'), ['category' => $cat])) }}" class="menu-item justify-between">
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
                                @foreach ($transactions as $t)
                                    @php $isSale = $t->type == 'sale'; $d = \Carbon\Carbon::parse($t->date); @endphp
                                    <tr class="cursor-pointer" @click="openEditModal({{ $editPayload($t) }})">
                                        <td class="whitespace-nowrap text-fg-2">
                                            <span class="num">{{ $d->isToday() ? 'Today' : ($d->isYesterday() ? 'Yesterday' : $d->format('d M Y')) }}</span>
                                        </td>
                                        <td class="max-w-0">
                                            <div class="flex items-center gap-3">
                                                <span class="icon-tile {{ $isSale ? 'icon-tile-pos' : 'icon-tile-neg' }} h-7 w-7 rounded-md" title="{{ $isSale ? 'Income' : 'Expense' }}">
                                                    <x-icon :name="$isSale ? 'arrow-in' : 'arrow-out'" class="h-3.5 w-3.5" stroke="2" />
                                                </span>
                                                <span class="truncate font-medium text-fg">{{ $t->description }}</span>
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
                                            <x-dropdown width="w-40">
                                                <x-slot:trigger>
                                                    <button type="button" class="btn btn-tertiary btn-sm btn-icon" aria-label="Actions for {{ $t->description }}">
                                                        <x-icon name="dots" class="h-4 w-4" />
                                                    </button>
                                                </x-slot:trigger>
                                                <button type="button" class="menu-item" @click="openEditModal({{ $editPayload($t) }})">
                                                    <x-icon name="pencil" class="h-4 w-4" /> Edit
                                                </button>
                                                <form action="{{ route('transactions.destroy', $t->id) }}" method="POST"
                                                    data-confirm="“{{ $t->description }}” will be permanently deleted." data-confirm-title="Delete this entry?">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="menu-item menu-item-danger"><x-icon name="trash" class="h-4 w-4" /> Delete</button>
                                                </form>
                                            </x-dropdown>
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
                                <span class="text-xs font-medium text-fg-2">{{ $dayDate->isToday() ? 'Today' : ($dayDate->isYesterday() ? 'Yesterday' : $dayDate->format('D, d M Y')) }}</span>
                                <span class="num text-xs font-medium {{ $dayNet >= 0 ? 'text-pos' : 'text-neg' }}">{{ $dayNet > 0 ? '+' : '' }}<x-money :value="$dayNet" /></span>
                            </div>
                            <div class="list border-b border-line last:border-b-0">
                                @foreach ($items as $t)
                                    @php $isSale = $t->type == 'sale'; @endphp
                                    <button type="button" @click="openEditModal({{ $editPayload($t) }})" class="list-row list-row-link w-full text-left">
                                        <span class="icon-tile {{ $isSale ? 'icon-tile-pos' : 'icon-tile-neg' }} h-9 w-9">
                                            <x-icon :name="$isSale ? 'arrow-in' : 'arrow-out'" class="h-4 w-4" stroke="2" />
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-sm font-medium text-fg">{{ $t->description }}</span>
                                            <span class="mt-0.5 flex items-center gap-1.5 text-xs text-fg-3">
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
                @else
                    <x-empty icon="document" title="No transactions in this view" body="Record a sale or expense, or pick a different period or filter.">
                        <button type="button" @click="openCreateModal()" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" stroke="2" /> New entry</button>
                    </x-empty>
                @endif
            </section>

            {{-- Right rail --}}
            <div class="grid min-w-0 content-start gap-4 md:grid-cols-2 lg:gap-6 xl:col-span-4 xl:grid-cols-1">
                <section x-data="businessPosition({
                        cashProfit: {{ \Illuminate\Support\Js::from($profit) }},
                        stockValue: {{ \Illuminate\Support\Js::from((float) $position['stockValue']) }},
                        udhariNet: {{ \Illuminate\Support\Js::from($udhariNet) }}
                    })" class="card" aria-labelledby="worth-heading">
                    <div class="card-head">
                        <h2 id="worth-heading" class="card-title flex items-center gap-2"><x-icon name="scale" class="h-4 w-4 text-fg-3" /> Business worth</h2>
                        <span class="caption">{{ $rangeLabel }}</span>
                    </div>

                    <div class="space-y-0.5 px-4 py-3 text-sm sm:px-5">
                        <div class="flex h-9 items-center justify-between gap-3">
                            <span class="text-fg-2">Cash profit</span>
                            <span class="num font-medium {{ $profit < 0 ? 'text-neg' : 'text-fg' }}"><x-money :value="$profit" /></span>
                        </div>
                        <label class="flex h-9 cursor-pointer items-center justify-between gap-3 transition-opacity" :class="includeStock ? '' : 'opacity-45'">
                            <span class="flex items-center gap-2.5 text-fg-2">
                                <input type="checkbox" x-model="includeStock" @change="persist()" class="peer sr-only" aria-label="Include stock value">
                                <span class="switch scale-90"><span class="switch-thumb"></span></span>
                                <a href="{{ route('stock.index') }}" class="hover:text-fg" @click.stop>Stock value</a>
                            </span>
                            <span class="num font-medium text-fg">+<x-money :value="$position['stockValue']" /></span>
                        </label>
                        <label class="flex h-9 cursor-pointer items-center justify-between gap-3 transition-opacity" :class="includeUdhari ? '' : 'opacity-45'">
                            <span class="flex items-center gap-2.5 text-fg-2">
                                <input type="checkbox" x-model="includeUdhari" @change="persist()" class="peer sr-only" aria-label="Include udhari">
                                <span class="switch scale-90"><span class="switch-thumb"></span></span>
                                <a href="{{ route('udhari.index') }}" class="hover:text-fg" @click.stop>Udhari receivable</a>
                            </span>
                            <span class="num font-medium text-pos">+<x-money :value="$position['receivable']" /></span>
                        </label>
                        <div class="flex h-9 items-center justify-between gap-3 pl-[2.875rem] transition-opacity" :class="includeUdhari ? '' : 'opacity-45'">
                            <span class="text-fg-2">Udhari payable</span>
                            <span class="num font-medium text-neg">−<x-money :value="$position['payable']" /></span>
                        </div>
                    </div>
                    <div class="flex items-center justify-between gap-3 border-t border-line bg-surface-2 px-4 py-3.5 sm:px-5 rounded-b-xl">
                        <span class="text-sm font-medium text-fg">Net business worth</span>
                        <span class="num text-lg font-semibold" :class="totalWorth() < 0 ? 'text-neg' : 'text-fg'" x-text="formatCurrency(totalWorth())"><x-money :value="$profit" /></span>
                    </div>
                </section>

                @php
                    $byCategory = $expenses->groupBy('category')->map->sum('amount')->sortDesc();
                    $catTotal = max(1, $byCategory->sum());
                @endphp
                <section class="card" aria-labelledby="spend-heading">
                    <div class="card-head">
                        <h2 id="spend-heading" class="card-title flex items-center gap-2"><x-icon name="pie" class="h-4 w-4 text-fg-3" /> Spending</h2>
                        <a href="{{ route('reports.index', $hasCustomRange ? ['start_date' => request('start_date'), 'end_date' => request('end_date')] : ['date' => $currentFilters['date']]) }}" class="btn btn-tertiary btn-sm -mr-1.5">Report <x-icon name="chevron-right" class="h-3.5 w-3.5" /></a>
                    </div>
                    @if ($byCategory->count())
                        <ul class="space-y-3 px-4 py-4 sm:px-5">
                            @foreach ($byCategory->take(5) as $name => $amount)
                                <li>
                                    <div class="mb-1 flex items-baseline justify-between gap-3 text-sm">
                                        <span class="truncate text-fg-2">{{ $name }}</span>
                                        <span class="num font-medium text-fg"><x-money :value="$amount" /><span class="ml-1.5 text-xs font-normal text-fg-3">{{ round($amount / $catTotal * 100) }}%</span></span>
                                    </div>
                                    <div class="h-1.5 overflow-hidden rounded-full bg-surface-2"><div class="h-full rounded-full bg-chart-neg" style="width: {{ max(2, $amount / $byCategory->max() * 100) }}%"></div></div>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="px-4 py-4 text-sm text-fg-2 sm:px-5">No expenses in this period.</p>
                    @endif
                </section>

                <section class="card" aria-labelledby="low-heading">
                    <div class="card-head">
                        <h2 id="low-heading" class="card-title flex items-center gap-2"><x-icon name="warning" class="h-4 w-4 text-fg-3" /> Low stock</h2>
                        <a href="{{ route('stock.index') }}" class="btn btn-tertiary btn-sm -mr-1.5">View all <x-icon name="chevron-right" class="h-3.5 w-3.5" /></a>
                    </div>
                    @if ($lowStockItems->count())
                        <ul class="list">
                            @foreach ($lowStockItems as $item)
                                <li class="flex items-center justify-between gap-3 px-4 py-2.5 sm:px-5">
                                    <span class="truncate text-sm text-fg">{{ $item->name }}</span>
                                    <span class="badge badge-warn num">{{ $item->quantity }} left</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="flex items-center gap-2 px-4 py-4 text-sm text-fg-2 sm:px-5">
                            <x-icon name="check-circle" class="h-4 w-4 text-pos" /> Everything is well stocked.
                        </p>
                    @endif
                </section>
            </div>
        </div>

        <button type="button" @click="openCreateModal()" x-show="!showModal" x-transition.opacity class="fab sm:hidden" aria-label="New entry">
            <x-icon name="plus" class="h-5 w-5" stroke="2.2" /> New entry
        </button>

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
                        :class="form.type === 'sale' ? 'segment-active !text-pos' : ''" class="segment h-9 flex-1 sm:h-8">
                        <x-icon name="arrow-in" class="h-4 w-4" stroke="2" /> Income
                    </button>
                    <button type="button" role="radio" @click="setType('expense')" :aria-checked="form.type === 'expense'"
                        :class="form.type === 'expense' ? 'segment-active !text-neg' : ''" class="segment h-9 flex-1 sm:h-8">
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
                                :class="form.category === cat ? '!border-brand !bg-brand-soft !text-brand-fg' : ''" class="btn btn-secondary btn-sm h-9 sm:h-8" x-text="cat"></button>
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
                    <button type="submit" :disabled="submitting" class="btn btn-primary btn-lg sm:h-9 sm:px-4 sm:text-sm">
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
