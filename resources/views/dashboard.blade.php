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

        $udhariNet = (float) ($position['receivable'] - $position['payable']);

        $groups = $transactions->groupBy(fn ($t) => \Carbon\Carbon::parse($t->date)->format('Y-m-d'));
        $firstName = \Illuminate\Support\Str::of(Auth::user()->name)->trim()->explode(' ')->first();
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
                    const sign = value > 0 ? '+' : (value < 0 ? '−' : '');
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
    })" x-init="init()" x-on:keydown.escape.window="closeModal()" class="animate-fade-up">

        <x-page-header title="Overview">
            <x-slot:eyebrow>Welcome back, {{ $firstName }}</x-slot:eyebrow>
            <x-slot:actions>
                <a href="{{ route('transactions.export', $exportParams) }}" class="btn btn-secondary">
                    <x-icon name="download" class="h-4 w-4" /> Export
                </a>
                <button type="button" @click="openCreateModal()" class="btn btn-primary">
                    <x-icon name="plus" class="h-4 w-4" stroke="2.4" /> New entry
                </button>
            </x-slot:actions>
        </x-page-header>

        {{-- Period selector --}}
        <div class="-mx-4 mb-5 overflow-x-auto px-4 no-scrollbar sm:mx-0 sm:px-0">
            <div class="flex items-center gap-2">
                @foreach (['month' => 'This month', 'today' => 'Today', 'all' => 'All time'] as $key => $label)
                    <a href="{{ route('dashboard', ['date' => $key, 'type' => request('type'), 'category' => request('category')]) }}"
                        class="chip {{ $activeRange === $key ? 'chip-active' : '' }}">{{ $label }}</a>
                @endforeach
                <button type="button" @click="showDateFilters = !showDateFilters"
                    class="chip {{ $activeRange === 'custom' ? 'chip-active' : '' }}" :aria-expanded="showDateFilters">
                    <x-icon name="calendar" class="h-3.5 w-3.5" />
                    {{ $activeRange === 'custom' ? $rangeLabel : 'Custom' }}
                </button>
            </div>
        </div>

        <div x-show="showDateFilters" x-cloak x-transition.opacity class="card card-pad mb-5">
            <form method="GET" action="{{ route('dashboard') }}" class="grid grid-cols-2 gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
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
                    <button type="submit" class="btn btn-dark flex-1 sm:flex-none">Apply</button>
                    @if (request('start_date') || request('end_date'))
                        <a href="{{ route('dashboard', ['type' => request('type'), 'category' => request('category')]) }}" class="btn btn-ghost">Clear</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="grid gap-4 lg:grid-cols-5 lg:gap-6">
            {{-- Net profit hero --}}
            <section class="hero-card lg:col-span-3" aria-label="Profit summary">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-white/60">Net profit · {{ $rangeLabel }}</p>
                    @if ($margin !== null)
                        <span class="rounded-full bg-white/10 px-2.5 py-1 text-2xs font-bold text-white/90 ring-1 ring-inset ring-white/15">
                            {{ $margin }}% margin
                        </span>
                    @endif
                </div>

                <p class="amount mt-3 text-[2.5rem] leading-none sm:text-5xl {{ $profit < 0 ? 'text-rose-300' : 'text-white' }}">
                    <x-money :value="$profit" :sign="true" />
                </p>

                <div class="mt-6 grid grid-cols-2 gap-3">
                    <div class="rounded-2xl bg-white/[0.06] p-3.5 ring-1 ring-inset ring-white/10">
                        <div class="flex items-center gap-1.5 text-xs font-semibold text-white/60">
                            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-mint-400/20 text-mint-300">
                                <x-icon name="arrow-in" class="h-3 w-3" stroke="2.6" />
                            </span>
                            Sales
                        </div>
                        <p class="amount mt-1.5 text-lg text-white sm:text-xl"><x-money :value="$income" /></p>
                    </div>
                    <div class="rounded-2xl bg-white/[0.06] p-3.5 ring-1 ring-inset ring-white/10">
                        <div class="flex items-center gap-1.5 text-xs font-semibold text-white/60">
                            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-rose-400/20 text-rose-300">
                                <x-icon name="arrow-out" class="h-3 w-3" stroke="2.6" />
                            </span>
                            Expenses
                        </div>
                        <p class="amount mt-1.5 text-lg text-white sm:text-xl"><x-money :value="$expense" /></p>
                    </div>
                </div>

                <div class="mt-5">
                    <div class="flex h-1.5 overflow-hidden rounded-full bg-mint-400/80">
                        <div class="h-full rounded-full bg-rose-400" style="width: {{ $expenseShare }}%"></div>
                    </div>
                    <p class="mt-2 text-2xs font-medium text-white/50">
                        @if ($income > 0)
                            Expenses are {{ round($expenseShare) }}% of sales
                        @elseif ($expense > 0)
                            No sales recorded in this period yet
                        @else
                            Nothing recorded in this period yet
                        @endif
                    </p>
                </div>
            </section>

            {{-- Business position --}}
            <section x-data="businessPosition({
                    cashProfit: {{ \Illuminate\Support\Js::from($profit) }},
                    stockValue: {{ \Illuminate\Support\Js::from((float) $position['stockValue']) }},
                    udhariNet: {{ \Illuminate\Support\Js::from($udhariNet) }}
                })" class="card flex flex-col lg:col-span-2" aria-label="Business position">
                <div class="card-header pb-1">
                    <h2 class="card-title">Business worth</h2>
                    <span class="badge badge-neutral">Live</span>
                </div>
                <div class="px-5 sm:px-6">
                    <p class="amount text-3xl" :class="totalWorth() >= 0 ? 'text-ink-900 dark:text-white' : 'text-rose-600 dark:text-rose-400'"
                        x-text="formatCurrency(totalWorth())"><x-money :value="$profit" :sign="true" /></p>
                    <p class="mt-1 text-xs text-ink-500 dark:text-ink-400">
                        Cash profit<span x-show="includeStock"> + stock</span><span x-show="includeUdhari"> + net udhari</span>
                    </p>
                </div>

                <div class="list mt-3 border-t border-ink-100 dark:border-white/[0.05]">
                    <label class="list-row cursor-pointer">
                        <span class="tile tile-brand h-9 w-9 rounded-xl"><x-icon name="box" class="h-4 w-4" /></span>
                        <span class="min-w-0 flex-1">
                            <a href="{{ route('stock.index') }}" class="block text-sm font-semibold text-ink-900 hover:text-brand-600 dark:text-white dark:hover:text-brand-300">Stock value</a>
                            <span class="amount block text-xs font-semibold text-ink-500 dark:text-ink-400"><x-money :value="$position['stockValue']" /></span>
                        </span>
                        <input type="checkbox" x-model="includeStock" @change="persist()" class="peer sr-only" aria-label="Include stock value in business worth">
                        <span class="switch"><span class="switch-thumb"></span></span>
                    </label>
                    <label class="list-row cursor-pointer">
                        <span class="tile {{ $udhariNet >= 0 ? 'tile-success' : 'tile-danger' }} h-9 w-9 rounded-xl"><x-icon name="exchange" class="h-4 w-4" /></span>
                        <span class="min-w-0 flex-1">
                            <a href="{{ route('udhari.index') }}" class="block text-sm font-semibold text-ink-900 hover:text-brand-600 dark:text-white dark:hover:text-brand-300">Udhari net</a>
                            <span class="block truncate text-xs text-ink-500 dark:text-ink-400">
                                <span class="amount font-semibold {{ $udhariNet >= 0 ? 'text-mint-600 dark:text-mint-400' : 'text-rose-600 dark:text-rose-400' }}"><x-money :value="$udhariNet" :sign="true" /></span>
                                · <x-money :value="$position['receivable']" /> in, <x-money :value="$position['payable']" /> out
                            </span>
                        </span>
                        <input type="checkbox" x-model="includeUdhari" @change="persist()" class="peer sr-only" aria-label="Include net udhari in business worth">
                        <span class="switch"><span class="switch-thumb"></span></span>
                    </label>
                </div>
            </section>
        </div>

        {{-- Transactions --}}
        <section class="mt-8" aria-labelledby="transactions-heading">
            <div class="mb-3 flex items-center justify-between gap-3">
                <h2 id="transactions-heading" class="flex items-center gap-2 text-lg font-bold tracking-tight text-ink-900 dark:text-white">
                    Transactions
                    <span class="badge badge-neutral tabular-nums">{{ count($transactions) }}</span>
                </h2>
                <a href="{{ route('transactions.export', $exportParams) }}" class="btn btn-ghost btn-sm sm:hidden" aria-label="Export transactions">
                    <x-icon name="download" class="h-4 w-4" /> Export
                </a>
            </div>

            <div class="-mx-4 mb-4 overflow-x-auto px-4 no-scrollbar sm:mx-0 sm:px-0">
                <div class="flex items-center gap-2">
                    @foreach (['all' => 'All', 'sale' => 'Income', 'expense' => 'Expenses'] as $key => $label)
                        <a href="{{ route('dashboard', array_merge(request()->except(['type', 'category']), ['type' => $key])) }}"
                            class="chip {{ $currentFilters['type'] === $key ? 'chip-active' : '' }}">
                            @if ($key === 'sale')<span class="h-1.5 w-1.5 rounded-full bg-mint-500"></span>@endif
                            @if ($key === 'expense')<span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>@endif
                            {{ $label }}
                        </a>
                    @endforeach

                    @if ($currentFilters['type'] === 'expense')
                        <span class="mx-1 h-5 w-px flex-shrink-0 bg-ink-200 dark:bg-white/10" aria-hidden="true"></span>
                        @foreach (array_merge(['all'], $expenseCategories) as $cat)
                            <a href="{{ route('dashboard', array_merge(request()->except('category'), ['category' => $cat])) }}"
                                class="chip {{ request('category', 'all') === $cat ? 'chip-active' : '' }}">
                                {{ $cat === 'all' ? 'All categories' : $cat }}
                            </a>
                        @endforeach
                    @endif
                </div>
            </div>

            @forelse ($groups as $day => $items)
                @php
                    $dayDate = \Carbon\Carbon::parse($day);
                    $dayNet = $items->where('type', 'sale')->sum('amount') - $items->where('type', 'expense')->sum('amount');
                @endphp
                <div class="mb-4">
                    <div class="mb-2 flex items-baseline justify-between px-1">
                        <h3 class="text-xs font-bold uppercase tracking-[0.1em] text-ink-500 dark:text-ink-400">
                            {{ $dayDate->isToday() ? 'Today' : ($dayDate->isYesterday() ? 'Yesterday' : $dayDate->format('D, d M Y')) }}
                        </h3>
                        <span class="amount text-xs {{ $dayNet >= 0 ? 'text-mint-600 dark:text-mint-400' : 'text-rose-600 dark:text-rose-400' }}">
                            <x-money :value="$dayNet" :sign="true" />
                        </span>
                    </div>

                    <div class="card list overflow-hidden">
                        @foreach ($items as $t)
                            @php $isSale = $t->type == 'sale'; @endphp
                            <div class="group flex items-center">
                                <button type="button"
                                    @click="openEditModal({{ \Illuminate\Support\Js::from([
                                        'id' => $t->id,
                                        'type' => $t->type,
                                        'amount' => (string) $t->amount,
                                        'date' => \Carbon\Carbon::parse($t->date)->format('Y-m-d'),
                                        'description' => $t->description,
                                        'category' => $t->category,
                                        'product_id' => $t->product_id,
                                        'quantity' => $t->quantity,
                                    ]) }})"
                                    class="list-row list-row-interactive min-w-0 flex-1 text-left" aria-label="Edit {{ $t->description }}">
                                    <span class="tile {{ $isSale ? 'tile-success' : 'tile-danger' }}">
                                        <x-icon :name="$isSale ? 'arrow-in' : 'arrow-out'" stroke="2.2" />
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-semibold text-ink-900 dark:text-white">{{ $t->description }}</span>
                                        <span class="mt-0.5 flex items-center gap-1.5 text-xs text-ink-500 dark:text-ink-400">
                                            <span class="truncate">{{ $t->category }}</span>
                                            @if ($t->product_id && $t->quantity)
                                                <span class="badge badge-brand"><x-icon name="box" class="h-3 w-3" /> {{ $t->quantity }}</span>
                                            @endif
                                        </span>
                                    </span>
                                    <span class="amount whitespace-nowrap text-[0.95rem] {{ $isSale ? 'text-mint-600 dark:text-mint-400' : 'text-ink-900 dark:text-white' }}">
                                        {{ $isSale ? '+' : '−' }}<x-money :value="$t->amount" :decimals="fmod((float) $t->amount, 1) ? 2 : 0" />
                                    </span>
                                </button>

                                <form action="{{ route('transactions.destroy', $t->id) }}" method="POST"
                                    class="hidden pr-3 sm:block" onsubmit="return confirm('Delete this entry? This cannot be undone.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="icon-btn opacity-60 transition group-hover:opacity-100 hover:!bg-rose-50 hover:!text-rose-600 dark:hover:!bg-rose-500/10 dark:hover:!text-rose-400"
                                        title="Delete entry" aria-label="Delete {{ $t->description }}">
                                        <x-icon name="trash" class="h-4 w-4" />
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="card flex flex-col items-center px-6 py-14 text-center">
                    <span class="tile tile-brand mb-4 h-14 w-14 rounded-2xl"><x-icon name="document" class="h-6 w-6" /></span>
                    <h3 class="text-base font-bold text-ink-900 dark:text-white">No transactions here yet</h3>
                    <p class="mt-1 max-w-xs text-sm text-ink-500 dark:text-ink-400">Record a sale or expense, or try a different period or filter.</p>
                    <button type="button" @click="openCreateModal()" class="btn btn-primary mt-5">
                        <x-icon name="plus" class="h-4 w-4" stroke="2.4" /> Add first entry
                    </button>
                </div>
            @endforelse
        </section>

        {{-- Floating action button (mobile / tablet) --}}
        <button type="button" @click="openCreateModal()" x-show="!showModal" x-transition.opacity class="fab" aria-label="New entry">
            <x-icon name="plus" class="h-5 w-5" stroke="2.6" /> New entry
        </button>

        {{-- Add / edit entry sheet --}}
        <x-sheet show="showModal" close="closeModal()" title-text="modalTitle()" title="Entry">
            @if ($errors->any())
                <div class="alert alert-error mb-5">
                    <x-icon name="alert-circle" class="mt-0.5 h-4 w-4" />
                    <div>
                        <p class="font-semibold">Please fix the details below and try again.</p>
                        <ul class="mt-1 list-disc space-y-0.5 pl-4 font-normal">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            <form x-bind:action="formAction()" method="POST" class="space-y-5" @submit="submitting = true">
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

                <div class="segmented" role="tablist" aria-label="Entry type">
                    <button type="button" role="tab" @click="setType('sale')" :aria-selected="form.type === 'sale'"
                        :class="form.type === 'sale' ? 'segmented-item-active !text-mint-600 dark:!text-mint-400' : ''" class="segmented-item">
                        <x-icon name="arrow-in" class="h-4 w-4" stroke="2.4" /> Income
                    </button>
                    <button type="button" role="tab" @click="setType('expense')" :aria-selected="form.type === 'expense'"
                        :class="form.type === 'expense' ? 'segmented-item-active !text-rose-600 dark:!text-rose-400' : ''" class="segmented-item">
                        <x-icon name="arrow-out" class="h-4 w-4" stroke="2.4" /> Expense
                    </button>
                </div>

                <div>
                    <label for="entry-amount" class="label">Amount</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-2xl font-bold text-ink-400">₹</span>
                        <input id="entry-amount" type="number" name="amount" x-model="form.amount" required step="0.01"
                            inputmode="decimal" placeholder="0" class="input input-amount">
                    </div>
                </div>

                <div x-show="form.type === 'sale' && products.length > 0" x-transition.opacity class="space-y-3 rounded-2xl bg-ink-50 p-3.5 dark:bg-white/[0.03]">
                    <div>
                        <label for="entry-product" class="label flex items-center gap-1.5">
                            <x-icon name="box" class="h-3.5 w-3.5" /> Sold from stock <span class="font-normal text-ink-400">(optional)</span>
                        </label>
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
                            <button type="button" @click="stepQuantity(-1)" class="btn btn-secondary h-12 w-12 !px-0" aria-label="Decrease quantity">
                                <x-icon name="minus" class="h-4 w-4" stroke="2.4" />
                            </button>
                            <input id="entry-qty" type="number" x-model="form.quantity" @input="recalculateAmount()" min="1" step="1" inputmode="numeric"
                                :max="selectedProduct() ? selectedProduct().quantity : null" class="input text-center text-lg font-bold tabular-nums">
                            <button type="button" @click="stepQuantity(1)" class="btn btn-secondary h-12 w-12 !px-0" aria-label="Increase quantity">
                                <x-icon name="plus" class="h-4 w-4" stroke="2.4" />
                            </button>
                        </div>
                        <p class="mt-1.5 text-xs text-ink-500 dark:text-ink-400" x-show="selectedProduct()"
                            x-text="selectedProduct() ? `₹${selectedProduct().sell_price} each · amount updates automatically` : ''"></p>
                    </div>
                </div>

                <div>
                    <label for="entry-description" class="label">Description</label>
                    <input id="entry-description" type="text" name="description" x-model="form.description" required
                        :placeholder="form.type === 'sale' ? 'e.g. Counter sale' : 'e.g. Electricity bill'" class="input" autocomplete="off">
                </div>

                <div x-show="form.type === 'expense'" x-transition.opacity>
                    <span class="label">Category</span>
                    <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="Expense category">
                        <template x-for="cat in expenseCategories" :key="cat">
                            <button type="button" role="radio" @click="form.category = cat" :aria-checked="form.category === cat"
                                :class="form.category === cat ? 'chip-active' : ''" class="chip min-h-[40px] px-4 text-sm" x-text="cat"></button>
                        </template>
                    </div>
                </div>

                <div>
                    <label for="entry-date" class="label">Date</label>
                    <input id="entry-date" type="date" name="date" x-model="form.date" required class="input">
                </div>

                <button type="submit" :disabled="submitting" class="btn btn-lg btn-block"
                    :class="form.type === 'sale' ? 'btn-success' : 'btn-danger'">
                    <svg x-show="submitting" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span x-text="submitting ? 'Saving…' : submitLabel()">Save entry</span>
                </button>
            </form>

            <form x-show="form.mode === 'edit' && form.id" method="POST" x-bind:action="deleteAction()" class="mt-2"
                onsubmit="return confirm('Delete this entry? This cannot be undone.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-ghost btn-block btn-danger-soft">
                    <x-icon name="trash" class="h-4 w-4" /> Delete entry
                </button>
            </form>
        </x-sheet>
    </div>
</x-app-layout>
