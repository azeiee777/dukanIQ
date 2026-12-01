<x-app-layout>
    @php
        $defaultDate = now()->format('Y-m-d');
        $lowCount = $lowStock->count();
    @endphp

    <script>
        function stockPage(config) {
            return {
                showProductModal: false,
                showPurchaseModal: false,
                showAdjustModal: false,
                showDeleteConfirm: false,
                showActions: false,
                submitting: false,
                query: '',
                onlyLow: false,
                defaultDate: config.defaultDate,
                productsBaseUrl: config.productsBaseUrl,
                active: null,
                productForm: {
                    mode: 'create',
                    id: null,
                    name: '',
                    cost_price: '',
                    sell_price: '',
                    low_stock_threshold: 5,
                    opening_quantity: '',
                },
                purchaseForm: {
                    productId: null,
                    productName: '',
                    quantity: '',
                    unit_cost: '',
                    date: config.defaultDate,
                    note: '',
                },
                adjustForm: {
                    productId: null,
                    productName: '',
                    direction: 'remove',
                    quantity: '',
                    date: config.defaultDate,
                    note: '',
                },
                deleteTarget: { id: null, name: '' },

                matches(name, isLow) {
                    if (this.onlyLow && !isLow) return false;
                    const q = this.query.trim().toLowerCase();
                    return !q || name.toLowerCase().includes(q);
                },
                openActions(product) {
                    this.active = product;
                    this.showActions = true;
                },
                fromActions(fn) {
                    const product = this.active;
                    this.showActions = false;
                    this[fn](product);
                },
                openAddProduct() {
                    this.productForm = {
                        mode: 'create', id: null, name: '', cost_price: '', sell_price: '',
                        low_stock_threshold: 5, opening_quantity: '',
                    };
                    this.submitting = false;
                    this.showProductModal = true;
                },
                openEditProduct(product) {
                    this.productForm = {
                        mode: 'edit', id: product.id, name: product.name,
                        cost_price: product.cost_price, sell_price: product.sell_price,
                        low_stock_threshold: product.low_stock_threshold, opening_quantity: '',
                    };
                    this.submitting = false;
                    this.showProductModal = true;
                },
                openPurchase(product) {
                    this.purchaseForm = {
                        productId: product.id, productName: product.name, quantity: '',
                        unit_cost: product.cost_price, date: this.defaultDate, note: '',
                    };
                    this.submitting = false;
                    this.showPurchaseModal = true;
                },
                openAdjust(product) {
                    this.adjustForm = {
                        productId: product.id, productName: product.name, direction: 'remove',
                        quantity: '', date: this.defaultDate, note: '',
                    };
                    this.submitting = false;
                    this.showAdjustModal = true;
                },
                openDeleteConfirm(product) {
                    this.deleteTarget = { id: product.id, name: product.name };
                    this.showDeleteConfirm = true;
                },
                closeAll() {
                    this.showProductModal = false;
                    this.showPurchaseModal = false;
                    this.showAdjustModal = false;
                    this.showDeleteConfirm = false;
                    this.showActions = false;
                },
                productFormAction() {
                    return this.productForm.mode === 'edit'
                        ? `${this.productsBaseUrl}/${this.productForm.id}`
                        : this.productsBaseUrl;
                },
                purchaseFormAction() {
                    return `${this.productsBaseUrl}/${this.purchaseForm.productId}/purchase`;
                },
                adjustFormAction() {
                    return `${this.productsBaseUrl}/${this.adjustForm.productId}/adjust`;
                },
                deleteFormAction() {
                    return `${this.productsBaseUrl}/${this.deleteTarget.id}`;
                },
                adjustSignedQuantity() {
                    const qty = parseInt(this.adjustForm.quantity || 0, 10);
                    return this.adjustForm.direction === 'remove' ? -Math.abs(qty) : Math.abs(qty);
                },
                purchaseTotal() {
                    const total = (parseFloat(this.purchaseForm.unit_cost) || 0) * (parseInt(this.purchaseForm.quantity, 10) || 0);
                    return '₹' + total.toLocaleString('en-IN', { maximumFractionDigits: 2 });
                },
            };
        }
    </script>

    <div x-data="stockPage({
        defaultDate: {{ \Illuminate\Support\Js::from($defaultDate) }},
        productsBaseUrl: {{ \Illuminate\Support\Js::from(url('/stock/products')) }}
    })" x-on:keydown.escape.window="closeAll()" class="animate-fade-up">

        <x-page-header title="Stock" subtitle="What's on your shelves, and what it's worth.">
            <x-slot:actions>
                <a href="{{ route('stock.export') }}" class="btn btn-secondary">
                    <x-icon name="download" class="h-4 w-4" /> Export
                </a>
                <button type="button" @click="openAddProduct()" class="btn btn-primary">
                    <x-icon name="plus" class="h-4 w-4" stroke="2.4" /> Add product
                </button>
            </x-slot:actions>
        </x-page-header>

        @if ($errors->any())
            <div class="alert alert-error mb-5" role="alert">
                <x-icon name="alert-circle" class="mt-0.5 h-4 w-4" />
                <div>
                    <p class="font-semibold">That didn't save. Please check and try again:</p>
                    <ul class="mt-1 list-disc space-y-0.5 pl-4 font-normal">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
            <section class="hero-card col-span-2" aria-label="Stock value">
                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-white/60">Total stock value</p>
                <p class="amount mt-3 text-4xl leading-none sm:text-[2.75rem]"><x-money :value="$stockValue" :decimals="2" /></p>
                <p class="mt-4 text-xs text-white/50">Valued at cost price across {{ $products->count() }} {{ \Illuminate\Support\Str::plural('product', $products->count()) }}</p>
            </section>

            <div class="card card-pad flex flex-col justify-between">
                <span class="tile tile-brand h-9 w-9 rounded-xl"><x-icon name="box" class="h-4 w-4" /></span>
                <div class="mt-4">
                    <p class="eyebrow">Products</p>
                    <p class="amount mt-1 text-2xl text-ink-900 dark:text-white">{{ $products->count() }}</p>
                </div>
            </div>

            <button type="button" @click="onlyLow = !onlyLow" :aria-pressed="onlyLow"
                class="card card-pad flex flex-col justify-between text-left transition hover:shadow-card-hover"
                :class="onlyLow ? 'ring-2 ring-amber-400' : ''">
                <span class="tile {{ $lowCount ? 'tile-warning' : 'tile-neutral' }} h-9 w-9 rounded-xl"><x-icon name="warning" class="h-4 w-4" /></span>
                <div class="mt-4">
                    <p class="eyebrow">Low stock</p>
                    <p class="amount mt-1 text-2xl {{ $lowCount ? 'text-amber-600 dark:text-amber-400' : 'text-ink-900 dark:text-white' }}">{{ $lowCount }}</p>
                </div>
            </button>
        </div>

        <section class="mt-8" aria-labelledby="products-heading">
            <div class="mb-3 flex items-center justify-between gap-3">
                <h2 id="products-heading" class="flex items-center gap-2 text-lg font-bold tracking-tight text-ink-900 dark:text-white">
                    Products <span class="badge badge-neutral tabular-nums">{{ $products->count() }}</span>
                </h2>
                <a href="{{ route('stock.export') }}" class="btn btn-ghost btn-sm sm:hidden"><x-icon name="download" class="h-4 w-4" /> Export</a>
            </div>

            @if ($products->count())
                <div class="mb-3 flex gap-2">
                    <div class="relative flex-1">
                        <x-icon name="search" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
                        <input type="search" x-model="query" placeholder="Search products" class="input input-icon" aria-label="Search products">
                    </div>
                    <button type="button" @click="onlyLow = !onlyLow" :aria-pressed="onlyLow"
                        class="chip min-h-[48px] rounded-2xl px-4" :class="onlyLow ? 'chip-active' : ''">
                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span> Low
                    </button>
                </div>
            @endif

            <div class="card list overflow-hidden">
                @forelse ($products as $product)
                    @php
                        $isLow = $product->isLowStock();
                        $payload = [
                            'id' => $product->id,
                            'name' => $product->name,
                            'cost_price' => (string) $product->cost_price,
                            'sell_price' => (string) $product->sell_price,
                            'low_stock_threshold' => $product->low_stock_threshold,
                            'quantity' => $product->quantity,
                        ];
                        $marginPct = (float) $product->sell_price > 0
                            ? round((((float) $product->sell_price - (float) $product->cost_price) / (float) $product->sell_price) * 100)
                            : null;
                    @endphp
                    <div class="flex items-center" x-show="matches({{ \Illuminate\Support\Js::from($product->name) }}, {{ $isLow ? 'true' : 'false' }})">
                        <button type="button" @click="openActions({{ \Illuminate\Support\Js::from($payload) }})"
                            class="list-row list-row-interactive min-w-0 flex-1 text-left">
                            <span class="tile {{ $isLow ? 'tile-warning' : 'tile-neutral' }}">{{ mb_strtoupper(mb_substr($product->name, 0, 1)) }}</span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-semibold text-ink-900 dark:text-white">{{ $product->name }}</span>
                                <span class="mt-0.5 block truncate text-xs text-ink-500 dark:text-ink-400">
                                    <span class="tabular-nums">Cost <x-money :value="$product->cost_price" :decimals="2" /> · Sell <x-money :value="$product->sell_price" :decimals="2" /></span>
                                    @if ($marginPct !== null)
                                        <span class="hidden sm:inline">· {{ $marginPct }}% margin</span>
                                    @endif
                                </span>
                            </span>
                            <span class="flex flex-col items-end gap-1">
                                <span class="amount text-[0.95rem] {{ $isLow ? 'text-amber-600 dark:text-amber-400' : 'text-ink-900 dark:text-white' }}">
                                    {{ number_format($product->quantity) }} <span class="text-xs font-semibold text-ink-400">units</span>
                                </span>
                                @if ($isLow)
                                    <span class="badge badge-warning">Low stock</span>
                                @endif
                            </span>
                            <x-icon name="dots" class="h-5 w-5 text-ink-400 lg:hidden" />
                        </button>

                        <div class="hidden items-center gap-1 pr-4 lg:flex">
                            <button type="button" @click="openPurchase({{ \Illuminate\Support\Js::from($payload) }})" class="icon-btn hover:!bg-mint-50 hover:!text-mint-600 dark:hover:!bg-mint-500/10 dark:hover:!text-mint-400" title="Stock in" aria-label="Stock in {{ $product->name }}">
                                <x-icon name="inbox-in" class="h-4 w-4" />
                            </button>
                            <button type="button" @click="openAdjust({{ \Illuminate\Support\Js::from($payload) }})" class="icon-btn hover:!bg-amber-50 hover:!text-amber-600 dark:hover:!bg-amber-500/10 dark:hover:!text-amber-400" title="Adjust stock" aria-label="Adjust stock for {{ $product->name }}">
                                <x-icon name="sliders" class="h-4 w-4" />
                            </button>
                            <button type="button" @click="openEditProduct({{ \Illuminate\Support\Js::from($payload) }})" class="icon-btn" title="Edit product" aria-label="Edit {{ $product->name }}">
                                <x-icon name="pencil" class="h-4 w-4" />
                            </button>
                            <button type="button" @click="openDeleteConfirm({{ \Illuminate\Support\Js::from($payload) }})" class="icon-btn hover:!bg-rose-50 hover:!text-rose-600 dark:hover:!bg-rose-500/10 dark:hover:!text-rose-400" title="Delete product" aria-label="Delete {{ $product->name }}">
                                <x-icon name="trash" class="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                @empty
                    <div class="flex flex-col items-center px-6 py-14 text-center">
                        <span class="tile tile-brand mb-4 h-14 w-14 rounded-2xl"><x-icon name="box" class="h-6 w-6" /></span>
                        <h3 class="text-base font-bold text-ink-900 dark:text-white">No products yet</h3>
                        <p class="mt-1 max-w-xs text-sm text-ink-500 dark:text-ink-400">Add your first product to track quantity, value and low-stock alerts.</p>
                        <button type="button" @click="openAddProduct()" class="btn btn-primary mt-5">
                            <x-icon name="plus" class="h-4 w-4" stroke="2.4" /> Add product
                        </button>
                    </div>
                @endforelse
            </div>

            @if ($products->count())
                <p x-show="query || onlyLow" x-cloak class="mt-3 text-center text-xs text-ink-500 dark:text-ink-400">
                    Filtering products ·
                    <button type="button" @click="query = ''; onlyLow = false" class="font-semibold text-brand-600 dark:text-brand-400">Clear</button>
                </p>
            @endif
        </section>

        <button type="button" @click="openAddProduct()" class="fab" aria-label="Add product">
            <x-icon name="plus" class="h-5 w-5" stroke="2.6" /> Product
        </button>

        {{-- Product actions (touch) --}}
        <x-sheet show="showActions" title-text="active ? active.name : ''" title="Product"
            subtitle-text="active ? `${active.quantity} units in stock` : ''">
            <div class="grid grid-cols-2 gap-3">
                <button type="button" @click="fromActions('openPurchase')" class="card flex flex-col items-start gap-3 p-4 text-left transition active:scale-[0.98]">
                    <span class="tile tile-success h-10 w-10 rounded-xl"><x-icon name="inbox-in" class="h-5 w-5" /></span>
                    <span><span class="block text-sm font-bold text-ink-900 dark:text-white">Stock in</span><span class="text-xs text-ink-500 dark:text-ink-400">Record a purchase</span></span>
                </button>
                <button type="button" @click="fromActions('openAdjust')" class="card flex flex-col items-start gap-3 p-4 text-left transition active:scale-[0.98]">
                    <span class="tile tile-warning h-10 w-10 rounded-xl"><x-icon name="sliders" class="h-5 w-5" /></span>
                    <span><span class="block text-sm font-bold text-ink-900 dark:text-white">Adjust</span><span class="text-xs text-ink-500 dark:text-ink-400">Damage or correction</span></span>
                </button>
            </div>
            <div class="mt-3 grid grid-cols-2 gap-3">
                <button type="button" @click="fromActions('openEditProduct')" class="btn btn-secondary">
                    <x-icon name="pencil" class="h-4 w-4" /> Edit
                </button>
                <button type="button" @click="fromActions('openDeleteConfirm')" class="btn btn-secondary !text-rose-600 dark:!text-rose-400">
                    <x-icon name="trash" class="h-4 w-4" /> Delete
                </button>
            </div>
        </x-sheet>

        {{-- Add / Edit product --}}
        <x-sheet show="showProductModal" title-text="productForm.mode === 'edit' ? 'Edit product' : 'Add product'" title="Product">
            <form method="POST" x-bind:action="productFormAction()" class="space-y-5" @submit="submitting = true">
                @csrf
                <template x-if="productForm.mode === 'edit'">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div>
                    <label for="p-name" class="label">Product name</label>
                    <input id="p-name" type="text" name="name" x-model="productForm.name" required placeholder="e.g. Basmati Rice 5kg" class="input" autocomplete="off">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="p-cost" class="label">Cost price</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 font-semibold text-ink-400">₹</span>
                            <input id="p-cost" type="number" name="cost_price" x-model="productForm.cost_price" required step="0.01" min="0" inputmode="decimal" placeholder="0.00" class="input pl-9 tabular-nums">
                        </div>
                    </div>
                    <div>
                        <label for="p-sell" class="label">Sell price</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 font-semibold text-ink-400">₹</span>
                            <input id="p-sell" type="number" name="sell_price" x-model="productForm.sell_price" required step="0.01" min="0" inputmode="decimal" placeholder="0.00" class="input pl-9 tabular-nums">
                        </div>
                    </div>
                </div>
                <p class="-mt-3 text-xs text-ink-500 dark:text-ink-400"
                    x-show="parseFloat(productForm.sell_price) > 0 && productForm.cost_price !== ''"
                    x-text="`Margin ${Math.round(((productForm.sell_price - productForm.cost_price) / productForm.sell_price) * 100)}% · ₹${(productForm.sell_price - productForm.cost_price).toFixed(2)} per unit`"></p>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="p-threshold" class="label">Alert below</label>
                        <input id="p-threshold" type="number" name="low_stock_threshold" x-model="productForm.low_stock_threshold" required min="0" step="1" inputmode="numeric" class="input tabular-nums">
                    </div>
                    <div x-show="productForm.mode === 'create'">
                        <label for="p-opening" class="label">Opening stock</label>
                        <input id="p-opening" type="number" name="opening_quantity" x-model="productForm.opening_quantity" min="0" step="1" inputmode="numeric" placeholder="0" class="input tabular-nums">
                    </div>
                </div>

                <button type="submit" :disabled="submitting" class="btn btn-primary btn-lg btn-block">
                    <span x-text="submitting ? 'Saving…' : (productForm.mode === 'edit' ? 'Update product' : 'Add product')">Save</span>
                </button>
            </form>
        </x-sheet>

        {{-- Stock in --}}
        <x-sheet show="showPurchaseModal" title="Stock in" subtitle-text="purchaseForm.productName">
            <form method="POST" x-bind:action="purchaseFormAction()" class="space-y-5" @submit="submitting = true">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="pu-qty" class="label">Quantity received</label>
                        <input id="pu-qty" type="number" name="quantity" x-model="purchaseForm.quantity" required min="1" step="1" inputmode="numeric" placeholder="0" class="input text-lg font-bold tabular-nums">
                    </div>
                    <div>
                        <label for="pu-cost" class="label">Cost per unit</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 font-semibold text-ink-400">₹</span>
                            <input id="pu-cost" type="number" name="unit_cost" x-model="purchaseForm.unit_cost" required min="0" step="0.01" inputmode="decimal" placeholder="0.00" class="input pl-9 text-lg font-bold tabular-nums">
                        </div>
                    </div>
                </div>
                <div class="flex items-center justify-between rounded-2xl bg-mint-50 px-4 py-3 text-sm dark:bg-mint-500/10">
                    <span class="font-medium text-mint-700 dark:text-mint-300">Purchase total</span>
                    <span class="amount text-mint-700 dark:text-mint-300" x-text="purchaseTotal()"></span>
                </div>
                <div>
                    <label for="pu-date" class="label">Date</label>
                    <input id="pu-date" type="date" name="date" x-model="purchaseForm.date" required class="input">
                </div>
                <div>
                    <label for="pu-note" class="label">Note <span class="font-normal text-ink-400">(optional)</span></label>
                    <input id="pu-note" type="text" name="note" x-model="purchaseForm.note" placeholder="e.g. Supplier name" class="input">
                </div>
                <button type="submit" :disabled="submitting" class="btn btn-success btn-lg btn-block">
                    <x-icon name="inbox-in" class="h-4 w-4" /> <span x-text="submitting ? 'Saving…' : 'Add stock'">Add stock</span>
                </button>
            </form>
        </x-sheet>

        {{-- Adjust stock --}}
        <x-sheet show="showAdjustModal" title="Adjust stock" subtitle-text="adjustForm.productName">
            <form method="POST" x-bind:action="adjustFormAction()" class="space-y-5" @submit="submitting = true">
                @csrf
                <input type="hidden" name="quantity" :value="adjustSignedQuantity()">

                <div class="segmented" role="tablist" aria-label="Adjustment direction">
                    <button type="button" role="tab" @click="adjustForm.direction = 'remove'" :aria-selected="adjustForm.direction === 'remove'"
                        :class="adjustForm.direction === 'remove' ? 'segmented-item-active !text-rose-600 dark:!text-rose-400' : ''" class="segmented-item">
                        <x-icon name="minus" class="h-4 w-4" stroke="2.4" /> Remove
                    </button>
                    <button type="button" role="tab" @click="adjustForm.direction = 'add'" :aria-selected="adjustForm.direction === 'add'"
                        :class="adjustForm.direction === 'add' ? 'segmented-item-active !text-mint-600 dark:!text-mint-400' : ''" class="segmented-item">
                        <x-icon name="plus" class="h-4 w-4" stroke="2.4" /> Add
                    </button>
                </div>
                <p class="-mt-3 text-xs text-ink-500 dark:text-ink-400"
                    x-text="adjustForm.direction === 'remove' ? 'For damage, loss or expiry.' : 'To correct a miscount.'"></p>

                <div>
                    <label for="ad-qty" class="label">Quantity</label>
                    <input id="ad-qty" type="number" x-model="adjustForm.quantity" required min="1" step="1" inputmode="numeric" placeholder="0" class="input text-lg font-bold tabular-nums">
                </div>
                <div>
                    <label for="ad-date" class="label">Date</label>
                    <input id="ad-date" type="date" name="date" x-model="adjustForm.date" required class="input">
                </div>
                <div>
                    <label for="ad-note" class="label">Reason <span class="font-normal text-ink-400">(optional)</span></label>
                    <input id="ad-note" type="text" name="note" x-model="adjustForm.note" placeholder="e.g. Damaged in transit" class="input">
                </div>
                <button type="submit" :disabled="submitting" class="btn btn-warning btn-lg btn-block">
                    <span x-text="submitting ? 'Saving…' : 'Save adjustment'">Save adjustment</span>
                </button>
            </form>
        </x-sheet>

        {{-- Delete confirmation --}}
        <x-sheet show="showDeleteConfirm" max-width="sm:max-w-sm">
            <div class="pt-4 text-center sm:pt-6">
                <span class="tile tile-danger mx-auto mb-4 h-12 w-12 rounded-2xl"><x-icon name="trash" class="h-5 w-5" /></span>
                <h3 class="text-lg font-bold text-ink-900 dark:text-white">Delete product?</h3>
                <p class="mt-1.5 text-sm text-ink-500 dark:text-ink-400">
                    This permanently removes <span class="font-semibold text-ink-800 dark:text-ink-200" x-text="deleteTarget.name"></span>
                    and its stock history. This can't be undone.
                </p>
            </div>
            <div class="mt-6 grid grid-cols-2 gap-3">
                <button type="button" @click="closeAll()" class="btn btn-secondary">Cancel</button>
                <form method="POST" x-bind:action="deleteFormAction()">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-block">Delete</button>
                </form>
            </div>
        </x-sheet>
    </div>
</x-app-layout>
