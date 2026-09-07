<x-app-layout>
    @php
        $defaultDate = now()->format('Y-m-d');
    @endphp

    <script>
        function stockPage(config) {
            return {
                showProductModal: false,
                showPurchaseModal: false,
                showAdjustModal: false,
                showDeleteConfirm: false,
                submitting: false,
                defaultDate: config.defaultDate,
                productsBaseUrl: config.productsBaseUrl,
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
                    date: this.defaultDate,
                    note: '',
                },
                adjustForm: {
                    productId: null,
                    productName: '',
                    direction: 'remove',
                    quantity: '',
                    date: this.defaultDate,
                    note: '',
                },
                deleteTarget: { id: null, name: '' },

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
            };
        }
    </script>

    <div x-data="stockPage({
        defaultDate: {{ \Illuminate\Support\Js::from($defaultDate) }},
        productsBaseUrl: {{ \Illuminate\Support\Js::from(url('/stock/products')) }}
    })" x-on:keydown.escape.window="closeAll()" class="pb-4">

        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-ink-900 dark:text-white tracking-tight mb-2">Stock</h1>
                <p class="text-ink-500 dark:text-ink-400 font-medium">What's currently on your shelves, and what it's worth.</p>
            </div>
            <button @click="openAddProduct()"
                class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl font-semibold text-sm text-white bg-aurora-gradient hover:brightness-110 shadow-glow-violet transition-all duration-200 transform active:scale-[0.98]">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 5v14m7-7H5"></path>
                </svg>
                Add Product
            </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6 mb-8">
            <div class="relative overflow-hidden bg-white/70 dark:bg-ink-900/50 glass-panel p-6 rounded-3xl border border-ink-200/70 dark:border-ink-800/70 shadow-glass">
                <p class="text-ink-500 dark:text-ink-400 text-xs font-semibold uppercase tracking-wider mb-1">Total Stock Value</p>
                <h3 class="text-3xl font-bold text-ink-900 dark:text-white">₹{{ number_format($stockValue, 2) }}</h3>
            </div>
            <div class="relative overflow-hidden bg-white/70 dark:bg-ink-900/50 glass-panel p-6 rounded-3xl border border-ink-200/70 dark:border-ink-800/70 shadow-glass">
                <p class="text-ink-500 dark:text-ink-400 text-xs font-semibold uppercase tracking-wider mb-1">Low Stock Items</p>
                <h3 class="text-3xl font-bold {{ $lowStock->count() > 0 ? 'text-amber-500' : 'text-ink-900 dark:text-white' }}">{{ $lowStock->count() }}</h3>
            </div>
        </div>

        <div class="bg-white/70 dark:bg-ink-900/50 glass-panel rounded-3xl border border-ink-200/70 dark:border-ink-800/70 shadow-glass overflow-hidden">
            <div class="px-6 py-5 border-b border-ink-200/70 dark:border-ink-800/70 flex items-center justify-between">
                <h2 class="text-lg font-bold text-ink-900 dark:text-white">Products</h2>
                <span class="text-xs font-semibold bg-ink-100 dark:bg-ink-800 text-ink-500 dark:text-ink-400 px-2.5 py-1 rounded-lg">{{ $products->count() }}</span>
            </div>

            @forelse ($products as $product)
                <div class="px-4 sm:px-6 py-4 flex flex-wrap items-center justify-between gap-3 border-b border-ink-100 dark:border-ink-800/50 last:border-b-0">
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold text-ink-900 dark:text-white truncate">{{ $product->name }}</p>
                        <p class="text-xs text-ink-500 dark:text-ink-400 mt-0.5">
                            Cost ₹{{ number_format($product->cost_price, 2) }} &middot; Sell ₹{{ number_format($product->sell_price, 2) }}
                        </p>
                    </div>
                    <div class="text-right">
                        <p class="font-bold {{ $product->isLowStock() ? 'text-amber-500' : 'text-ink-900 dark:text-white' }}">{{ $product->quantity }} units</p>
                        @if ($product->isLowStock())
                            <p class="text-[11px] font-semibold text-amber-500 uppercase tracking-wide">Low Stock</p>
                        @endif
                    </div>
                    <div class="flex items-center gap-1 ml-auto sm:ml-0">
                        <button type="button" @click="openPurchase({{ \Illuminate\Support\Js::from(['id' => $product->id, 'name' => $product->name, 'cost_price' => (string) $product->cost_price]) }})"
                            class="p-2 rounded-lg text-ink-400 dark:text-ink-500 hover:text-mint-500 hover:bg-mint-50 dark:hover:bg-mint-500/10 transition-all"
                            title="Stock In" aria-label="Stock In">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7L12 3 4 7m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                            </svg>
                        </button>
                        <button type="button" @click="openAdjust({{ \Illuminate\Support\Js::from(['id' => $product->id, 'name' => $product->name]) }})"
                            class="p-2 rounded-lg text-ink-400 dark:text-ink-500 hover:text-amber-500 hover:bg-amber-50 dark:hover:bg-amber-500/10 transition-all"
                            title="Adjust Stock" aria-label="Adjust Stock">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4" />
                            </svg>
                        </button>
                        <button type="button" @click="openEditProduct({{ \Illuminate\Support\Js::from(['id' => $product->id, 'name' => $product->name, 'cost_price' => (string) $product->cost_price, 'sell_price' => (string) $product->sell_price, 'low_stock_threshold' => $product->low_stock_threshold]) }})"
                            class="p-2 rounded-lg text-ink-400 dark:text-ink-500 hover:text-aurora-violet hover:bg-aurora-gradient-soft transition-all"
                            title="Edit Product" aria-label="Edit Product">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                            </svg>
                        </button>
                        <button type="button" @click="openDeleteConfirm({{ \Illuminate\Support\Js::from(['id' => $product->id, 'name' => $product->name]) }})"
                            class="p-2 rounded-lg text-ink-400 dark:text-ink-500 hover:text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-500/10 transition-all"
                            title="Delete Product" aria-label="Delete Product">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                        </button>
                    </div>
                </div>
            @empty
                <div class="text-center py-16 px-6">
                    <div class="w-16 h-16 bg-aurora-gradient-soft rounded-2xl flex items-center justify-center mx-auto mb-5">
                        <svg class="w-8 h-8 text-aurora-violet dark:text-fuchsia-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7L12 3 4 7m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-ink-900 dark:text-white mb-2">No products yet</h3>
                    <p class="text-ink-500 dark:text-ink-400 max-w-sm mx-auto mb-6">Add your first product to start tracking stock.</p>
                    <button @click="openAddProduct()"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl font-semibold text-sm text-white bg-aurora-gradient hover:brightness-110 shadow-glow-violet transition-all">
                        Add Product
                    </button>
                </div>
            @endforelse
        </div>

        {{-- Add / Edit Product modal --}}
        <div x-show="showProductModal" style="display: none;" class="fixed inset-0 z-[60]">
            <div x-show="showProductModal" x-transition.opacity @click="closeAll()" class="fixed inset-0 bg-ink-950/70 backdrop-blur-sm"></div>
            <div class="fixed inset-0 z-[60] overflow-y-auto flex items-end sm:items-center justify-center">
                <div class="w-full sm:p-4">
                    <div x-show="showProductModal" x-transition:enter="transition ease-out duration-300"
                        x-transition:enter-start="opacity-0 translate-y-8 sm:translate-y-4 sm:scale-95"
                        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                        x-transition:leave="transition ease-in duration-200"
                        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                        x-transition:leave-end="opacity-0 translate-y-8 sm:translate-y-4 sm:scale-95"
                        class="w-full sm:max-w-md sm:mx-auto bg-white/90 dark:bg-ink-850/90 glass-panel rounded-t-3xl sm:rounded-3xl shadow-glass border border-ink-200/70 dark:border-ink-700/70 overflow-hidden max-h-[92vh] overflow-y-auto">
                        <div class="sm:hidden flex justify-center pt-3 pb-1">
                            <div class="w-10 h-1.5 rounded-full bg-ink-300 dark:bg-ink-700"></div>
                        </div>
                        <div class="px-6 sm:px-8 py-5 sm:py-6 border-b border-ink-100 dark:border-ink-800 flex justify-between items-center">
                            <h3 class="text-lg sm:text-xl font-bold text-ink-900 dark:text-white" x-text="productForm.mode === 'edit' ? 'Edit Product' : 'Add Product'"></h3>
                            <button @click="closeAll()" class="text-ink-400 hover:text-ink-600 dark:hover:text-ink-200 transition-colors">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                </svg>
                            </button>
                        </div>

                        @if ($errors->any())
                            <div class="mx-6 sm:mx-8 mt-6 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-200">
                                <ul class="space-y-1">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form method="POST" x-bind:action="productFormAction()" class="p-6 sm:p-8 space-y-5" @submit="submitting = true">
                            @csrf
                            <template x-if="productForm.mode === 'edit'">
                                <input type="hidden" name="_method" value="PUT">
                            </template>

                            <div>
                                <label class="block text-xs font-semibold text-ink-500 dark:text-ink-400 uppercase tracking-wider mb-2">Product Name</label>
                                <input type="text" name="name" x-model="productForm.name" required placeholder="e.g. Basmati Rice 5kg"
                                    class="w-full px-4 py-3 font-medium rounded-xl bg-ink-50 dark:bg-ink-800/60 border border-ink-200 dark:border-ink-700 text-ink-900 dark:text-white focus:border-aurora-violet focus:ring-0 transition-all">
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-ink-500 dark:text-ink-400 uppercase tracking-wider mb-2">Cost Price</label>
                                    <input type="number" name="cost_price" x-model="productForm.cost_price" required step="0.01" min="0" placeholder="0.00"
                                        class="w-full px-4 py-3 font-medium rounded-xl bg-ink-50 dark:bg-ink-800/60 border border-ink-200 dark:border-ink-700 text-ink-900 dark:text-white focus:border-aurora-violet focus:ring-0 transition-all">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-ink-500 dark:text-ink-400 uppercase tracking-wider mb-2">Sell Price</label>
                                    <input type="number" name="sell_price" x-model="productForm.sell_price" required step="0.01" min="0" placeholder="0.00"
                                        class="w-full px-4 py-3 font-medium rounded-xl bg-ink-50 dark:bg-ink-800/60 border border-ink-200 dark:border-ink-700 text-ink-900 dark:text-white focus:border-aurora-violet focus:ring-0 transition-all">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-ink-500 dark:text-ink-400 uppercase tracking-wider mb-2">Low Stock Alert Below</label>
                                <input type="number" name="low_stock_threshold" x-model="productForm.low_stock_threshold" required min="0" step="1"
                                    class="w-full px-4 py-3 font-medium rounded-xl bg-ink-50 dark:bg-ink-800/60 border border-ink-200 dark:border-ink-700 text-ink-900 dark:text-white focus:border-aurora-violet focus:ring-0 transition-all">
                            </div>

                            <div x-show="productForm.mode === 'create'" x-transition>
                                <label class="block text-xs font-semibold text-ink-500 dark:text-ink-400 uppercase tracking-wider mb-2">Opening Stock (optional)</label>
                                <input type="number" name="opening_quantity" x-model="productForm.opening_quantity" min="0" step="1" placeholder="0"
                                    class="w-full px-4 py-3 font-medium rounded-xl bg-ink-50 dark:bg-ink-800/60 border border-ink-200 dark:border-ink-700 text-ink-900 dark:text-white focus:border-aurora-violet focus:ring-0 transition-all">
                            </div>

                            <div class="pt-2 safe-bottom">
                                <button type="submit" :disabled="submitting"
                                    :class="submitting ? 'opacity-70 cursor-not-allowed' : 'hover:brightness-110 active:scale-[0.98]'"
                                    class="w-full py-4 rounded-xl font-semibold text-white bg-aurora-gradient shadow-glow-violet transition-all transform">
                                    <span x-text="productForm.mode === 'edit' ? 'Update Product' : 'Add Product'"></span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        {{-- Stock In (Purchase) modal --}}
        <div x-show="showPurchaseModal" style="display: none;" class="fixed inset-0 z-[60]">
            <div x-show="showPurchaseModal" x-transition.opacity @click="closeAll()" class="fixed inset-0 bg-ink-950/70 backdrop-blur-sm"></div>
            <div class="fixed inset-0 z-[60] overflow-y-auto flex items-end sm:items-center justify-center">
                <div class="w-full sm:p-4">
                    <div x-show="showPurchaseModal" x-transition:enter="transition ease-out duration-300"
                        x-transition:enter-start="opacity-0 translate-y-8 sm:translate-y-4 sm:scale-95"
                        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                        x-transition:leave="transition ease-in duration-200"
                        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                        x-transition:leave-end="opacity-0 translate-y-8 sm:translate-y-4 sm:scale-95"
                        class="w-full sm:max-w-md sm:mx-auto bg-white/90 dark:bg-ink-850/90 glass-panel rounded-t-3xl sm:rounded-3xl shadow-glass border border-ink-200/70 dark:border-ink-700/70 overflow-hidden max-h-[92vh] overflow-y-auto">
                        <div class="sm:hidden flex justify-center pt-3 pb-1">
                            <div class="w-10 h-1.5 rounded-full bg-ink-300 dark:bg-ink-700"></div>
                        </div>
                        <div class="px-6 sm:px-8 py-5 sm:py-6 border-b border-ink-100 dark:border-ink-800">
                            <h3 class="text-lg sm:text-xl font-bold text-ink-900 dark:text-white">Stock In</h3>
                            <p class="text-sm text-ink-500 dark:text-ink-400 mt-1" x-text="purchaseForm.productName"></p>
                        </div>

                        <form method="POST" x-bind:action="purchaseFormAction()" class="p-6 sm:p-8 space-y-5" @submit="submitting = true">
                            @csrf
                            <div>
                                <label class="block text-xs font-semibold text-ink-500 dark:text-ink-400 uppercase tracking-wider mb-2">Quantity Received</label>
                                <input type="number" name="quantity" x-model="purchaseForm.quantity" required min="1" step="1" placeholder="0"
                                    class="w-full px-4 py-3 text-lg font-bold rounded-xl bg-ink-50 dark:bg-ink-800/60 border border-ink-200 dark:border-ink-700 text-ink-900 dark:text-white focus:border-aurora-violet focus:ring-0 transition-all">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-ink-500 dark:text-ink-400 uppercase tracking-wider mb-2">Cost per Unit</label>
                                <input type="number" name="unit_cost" x-model="purchaseForm.unit_cost" required min="0" step="0.01" placeholder="0.00"
                                    class="w-full px-4 py-3 font-medium rounded-xl bg-ink-50 dark:bg-ink-800/60 border border-ink-200 dark:border-ink-700 text-ink-900 dark:text-white focus:border-aurora-violet focus:ring-0 transition-all">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-ink-500 dark:text-ink-400 uppercase tracking-wider mb-2">Date</label>
                                <input type="date" name="date" x-model="purchaseForm.date" required
                                    class="w-full px-4 py-3 font-medium rounded-xl bg-ink-50 dark:bg-ink-800/60 border border-ink-200 dark:border-ink-700 text-ink-900 dark:text-white focus:border-aurora-violet focus:ring-0 transition-all">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-ink-500 dark:text-ink-400 uppercase tracking-wider mb-2">Note (optional)</label>
                                <input type="text" name="note" x-model="purchaseForm.note" placeholder="e.g. Supplier name"
                                    class="w-full px-4 py-3 font-medium rounded-xl bg-ink-50 dark:bg-ink-800/60 border border-ink-200 dark:border-ink-700 text-ink-900 dark:text-white focus:border-aurora-violet focus:ring-0 transition-all">
                            </div>
                            <div class="pt-2 safe-bottom">
                                <button type="submit" :disabled="submitting"
                                    :class="submitting ? 'opacity-70 cursor-not-allowed' : 'hover:brightness-110 active:scale-[0.98]'"
                                    class="w-full py-4 rounded-xl font-semibold text-white bg-mint-500 shadow-lg shadow-mint-500/30 transition-all transform">
                                    Add Stock
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        {{-- Adjust Stock modal --}}
        <div x-show="showAdjustModal" style="display: none;" class="fixed inset-0 z-[60]">
            <div x-show="showAdjustModal" x-transition.opacity @click="closeAll()" class="fixed inset-0 bg-ink-950/70 backdrop-blur-sm"></div>
            <div class="fixed inset-0 z-[60] overflow-y-auto flex items-end sm:items-center justify-center">
                <div class="w-full sm:p-4">
                    <div x-show="showAdjustModal" x-transition:enter="transition ease-out duration-300"
                        x-transition:enter-start="opacity-0 translate-y-8 sm:translate-y-4 sm:scale-95"
                        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                        x-transition:leave="transition ease-in duration-200"
                        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                        x-transition:leave-end="opacity-0 translate-y-8 sm:translate-y-4 sm:scale-95"
                        class="w-full sm:max-w-md sm:mx-auto bg-white/90 dark:bg-ink-850/90 glass-panel rounded-t-3xl sm:rounded-3xl shadow-glass border border-ink-200/70 dark:border-ink-700/70 overflow-hidden max-h-[92vh] overflow-y-auto">
                        <div class="sm:hidden flex justify-center pt-3 pb-1">
                            <div class="w-10 h-1.5 rounded-full bg-ink-300 dark:bg-ink-700"></div>
                        </div>
                        <div class="px-6 sm:px-8 py-5 sm:py-6 border-b border-ink-100 dark:border-ink-800">
                            <h3 class="text-lg sm:text-xl font-bold text-ink-900 dark:text-white">Adjust Stock</h3>
                            <p class="text-sm text-ink-500 dark:text-ink-400 mt-1" x-text="adjustForm.productName"></p>
                        </div>

                        <form method="POST" x-bind:action="adjustFormAction()" class="p-6 sm:p-8 space-y-5" @submit="submitting = true">
                            @csrf
                            <input type="hidden" name="quantity" :value="adjustSignedQuantity()">

                            <div class="grid grid-cols-2 gap-2 p-1 bg-ink-100 dark:bg-ink-800 rounded-2xl">
                                <button type="button" @click="adjustForm.direction = 'remove'"
                                    :class="adjustForm.direction === 'remove' ? 'bg-white dark:bg-ink-700 text-rose-500 shadow-sm' : 'text-ink-500 dark:text-ink-400'"
                                    class="py-3 text-sm font-semibold rounded-xl transition-all duration-200">
                                    Remove (damage, loss)
                                </button>
                                <button type="button" @click="adjustForm.direction = 'add'"
                                    :class="adjustForm.direction === 'add' ? 'bg-white dark:bg-ink-700 text-mint-500 shadow-sm' : 'text-ink-500 dark:text-ink-400'"
                                    class="py-3 text-sm font-semibold rounded-xl transition-all duration-200">
                                    Add (correction)
                                </button>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-ink-500 dark:text-ink-400 uppercase tracking-wider mb-2">Quantity</label>
                                <input type="number" x-model="adjustForm.quantity" required min="1" step="1" placeholder="0"
                                    class="w-full px-4 py-3 text-lg font-bold rounded-xl bg-ink-50 dark:bg-ink-800/60 border border-ink-200 dark:border-ink-700 text-ink-900 dark:text-white focus:border-aurora-violet focus:ring-0 transition-all">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-ink-500 dark:text-ink-400 uppercase tracking-wider mb-2">Date</label>
                                <input type="date" name="date" x-model="adjustForm.date" required
                                    class="w-full px-4 py-3 font-medium rounded-xl bg-ink-50 dark:bg-ink-800/60 border border-ink-200 dark:border-ink-700 text-ink-900 dark:text-white focus:border-aurora-violet focus:ring-0 transition-all">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-ink-500 dark:text-ink-400 uppercase tracking-wider mb-2">Reason</label>
                                <input type="text" name="note" x-model="adjustForm.note" placeholder="e.g. Damaged in transit"
                                    class="w-full px-4 py-3 font-medium rounded-xl bg-ink-50 dark:bg-ink-800/60 border border-ink-200 dark:border-ink-700 text-ink-900 dark:text-white focus:border-aurora-violet focus:ring-0 transition-all">
                            </div>
                            <div class="pt-2 safe-bottom">
                                <button type="submit" :disabled="submitting"
                                    :class="submitting ? 'opacity-70 cursor-not-allowed' : 'hover:brightness-110 active:scale-[0.98]'"
                                    class="w-full py-4 rounded-xl font-semibold text-white bg-amber-500 shadow-lg shadow-amber-500/30 transition-all transform">
                                    Save Adjustment
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        {{-- Delete confirmation modal --}}
        <div x-show="showDeleteConfirm" style="display: none;" class="fixed inset-0 z-[60]">
            <div x-show="showDeleteConfirm" x-transition.opacity @click="closeAll()" class="fixed inset-0 bg-ink-950/70 backdrop-blur-sm"></div>
            <div class="fixed inset-0 z-[60] overflow-y-auto flex items-center justify-center p-4">
                <div x-show="showDeleteConfirm" x-transition
                    class="w-full max-w-sm bg-white/90 dark:bg-ink-850/90 glass-panel rounded-3xl shadow-glass border border-ink-200/70 dark:border-ink-700/70 overflow-hidden p-6 sm:p-8">
                    <h3 class="text-lg font-bold text-ink-900 dark:text-white mb-2">Delete Product?</h3>
                    <p class="text-sm text-ink-500 dark:text-ink-400 mb-6">
                        This will permanently remove <span class="font-semibold" x-text="deleteTarget.name"></span> and its stock history. This can't be undone.
                    </p>
                    <div class="flex gap-3">
                        <button type="button" @click="closeAll()"
                            class="flex-1 py-3 rounded-xl font-semibold text-sm text-ink-700 dark:text-ink-200 bg-ink-100 dark:bg-ink-800 hover:bg-ink-200 dark:hover:bg-ink-700 transition-all">
                            Cancel
                        </button>
                        <form method="POST" x-bind:action="deleteFormAction()" class="flex-1">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                class="w-full py-3 rounded-xl font-semibold text-sm text-white bg-rose-500 hover:bg-rose-600 shadow-lg shadow-rose-500/25 transition-all">
                                Delete
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
