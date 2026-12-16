<x-app-layout>
    @php
        $defaultDate = now()->format('Y-m-d');
        $lowCount = $lowStock->count();
        $retailValue = $products->sum(fn ($p) => (float) $p->sell_price * (int) $p->quantity);
        $payloadFor = fn ($product) => [
            'id' => $product->id,
            'name' => $product->name,
            'cost_price' => (string) $product->cost_price,
            'sell_price' => (string) $product->sell_price,
            'low_stock_threshold' => $product->low_stock_threshold,
            'quantity' => $product->quantity,
        ];
    @endphp

    <script nonce="{{ Vite::cspNonce() }}">
        function stockPage(config) {
            return {
                showProductModal: config.openAdd,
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
        productsBaseUrl: {{ \Illuminate\Support\Js::from(url('/stock/products')) }},
        openAdd: {{ request()->boolean('new') ? 'true' : 'false' }}
    })" x-on:keydown.escape.window="closeAll()" class="animate-fade-in">

        <x-page-header title="Stock" :description="$lowCount ? $lowCount . ' ' . \Illuminate\Support\Str::plural('product', $lowCount) . ' running low. Time to restock.' : 'What is on your shelves and what it is worth.'" tone="marigold" who="crate">
            <x-slot:actions>
                <button type="button" @click="openAddProduct()" class="btn btn-primary">
                    <x-icon name="plus" class="h-4 w-4" stroke="2" /> Add product
                </button>
                <a href="{{ route('stock.export') }}" class="btn btn-secondary"><x-icon name="download" class="h-4 w-4" /> Excel</a>
            </x-slot:actions>
        </x-page-header>

        @if ($errors->any())
            <div class="alert alert-neg mb-5" role="alert">
                <x-icon name="alert-circle" class="mt-0.5 h-4 w-4" />
                <div>
                    <p class="font-medium">That didn't save. Please check and try again:</p>
                    <ul class="mt-1 list-disc space-y-0.5 pl-4">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        @php
            $potential = $retailValue - (float) $stockValue;
            $topByValue = $products->sortByDesc(fn ($p) => $p->stockValue())->take(5)->filter(fn ($p) => $p->stockValue() > 0);
            $topMax = max(1, (float) optional($topByValue->first())->stockValue());
        @endphp
        <section class="stat-strip" aria-label="Stock summary">
            <x-stat label="Stock value" tone="iris"><x-money :value="$stockValue" /><x-slot:note>What you paid for it</x-slot:note></x-stat>
            <x-stat label="Selling value" tone="mint"><x-money :value="$retailValue" />
                <x-slot:note>{{ $potential >= 0 ? 'Profit if all sells: ' : 'Loss if all sells: ' }}<x-money :value="abs($potential)" /></x-slot:note>
            </x-stat>
            <x-stat label="Units on hand" tone="marigold">{{ number_format($products->sum('quantity')) }}<x-slot:note>{{ $products->count() }} {{ \Illuminate\Support\Str::plural('product', $products->count()) }}</x-slot:note></x-stat>
            <x-stat label="Running low" tone="coral" as="button" @click="onlyLow = !onlyLow" ::aria-pressed="onlyLow">{{ $lowCount }}
                <x-slot:note><span x-text="onlyLow ? 'Showing only these' : 'Tap to see them'">Tap to see them</span></x-slot:note>
            </x-stat>
        </section>

        @if ($topByValue->count() > 1)
            <section class="card mt-3 sm:mt-4" aria-labelledby="top-heading">
                <div class="card-head"><div><h2 id="top-heading" class="card-title">Where your money sits</h2><p class="caption mt-0.5">Products holding the most stock value</p></div></div>
                <ul class="grid gap-x-8 gap-y-4 px-4 pb-5 sm:px-6 sm:pb-6 md:grid-cols-2">
                    @foreach ($topByValue->take(4) as $p)
                        <li class="min-w-0">
                            <div class="mb-1.5 flex items-baseline justify-between gap-3">
                                <span class="truncate font-medium">{{ $p->name }}</span>
                                <span class="num whitespace-nowrap font-medium"><x-money :value="$p->stockValue()" /> <span class="ml-1 text-sm font-normal text-fg-3">{{ $stockValue > 0 ? round($p->stockValue() / $stockValue * 100) : 0 }}%</span></span>
                            </div>
                            <span class="bar"><i style="width: {{ max(2, $p->stockValue() / $topMax * 100) }}%"></i></span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section class="card mt-3 overflow-hidden md:overflow-visible sm:mt-4" aria-labelledby="products-heading">
            <div class="card-head flex-wrap">
                <h2 id="products-heading" class="card-title">Products <span class="ml-1 font-normal text-fg-3">{{ $products->count() }}</span></h2>
                @if ($products->count())
                    <div class="flex w-full items-center gap-2 sm:w-auto">
                        <div class="relative flex-1 sm:w-60 sm:flex-none">
                            <x-icon name="search" class="field-icon" />
                            <input type="search" x-model="query" placeholder="Search products" class="input input-icon input-sm" aria-label="Search products">
                        </div>
                        <div class="segmented" role="tablist" aria-label="Filter">
                            <button type="button" role="tab" @click="onlyLow = false" :class="!onlyLow ? 'segment-active' : ''" class="segment">All</button>
                            <button type="button" role="tab" @click="onlyLow = true" :class="onlyLow ? 'segment-active' : ''" class="segment">
                                <span class="dot bg-[#ffb31a]"></span> Low
                            </button>
                        </div>
                    </div>
                @endif
            </div>

            @if ($products->count())
                {{-- Desktop / tablet --}}
                <div class="table-wrap hidden md:block">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th scope="col" class="w-[34%]">Product</th>
                                <th scope="col" class="text-right">Cost</th>
                                <th scope="col" class="text-right">Sell</th>
                                <th scope="col" class="text-right">Margin</th>
                                <th scope="col" class="w-40">In stock</th>
                                <th scope="col" class="text-right">Value</th>
                                <th scope="col" class="w-12"><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($products as $product)
                                @php
                                    $isLow = $product->isLowStock();
                                    $payload = \Illuminate\Support\Js::from($payloadFor($product));
                                    $sell = (float) $product->sell_price;
                                    $marginPct = $sell > 0 ? round((($sell - (float) $product->cost_price) / $sell) * 100) : null;
                                    $threshold = max(1, (int) $product->low_stock_threshold);
                                    $fill = min(100, ($product->quantity / ($threshold * 3)) * 100);
                                @endphp
                                <tr x-show="matches({{ \Illuminate\Support\Js::from($product->name) }}, {{ $isLow ? 'true' : 'false' }})">
                                    <td class="max-w-0">
                                        <div class="flex items-center gap-3">
                                            <span class="avatar {{ ['', 'avatar-mint', 'avatar-marigold', 'avatar-coral'][$loop->index % 4] }} h-9 w-9 text-sm">{{ mb_strtoupper(mb_substr($product->name, 0, 1)) }}</span>
                                            <span class="truncate font-medium text-fg">{{ $product->name }}</span>
                                        </div>
                                    </td>
                                    <td class="col-num text-fg-2"><x-money :value="$product->cost_price" :decimals="2" /></td>
                                    <td class="col-num text-fg"><x-money :value="$product->sell_price" :decimals="2" /></td>
                                    <td class="col-num {{ $marginPct !== null && $marginPct < 0 ? 'text-neg' : 'text-fg-2' }}">{{ $marginPct !== null ? $marginPct . '%' : '—' }}</td>
                                    <td>
                                        <div class="flex items-center gap-2.5">
                                            <span class="num w-10 font-medium {{ $isLow ? 'text-warn' : 'text-fg' }}">{{ number_format($product->quantity) }}</span>
                                            <span class="h-2 flex-1 overflow-hidden rounded-full bg-surface-2" title="Alert below {{ $product->low_stock_threshold }}">
                                                <span class="block h-full rounded-full {{ $isLow ? 'bg-[#ffb31a]' : 'bg-chart-pos' }}" style="width: {{ $fill }}%"></span>
                                            </span>
                                        </div>
                                    </td>
                                    <td class="col-num font-medium text-fg"><x-money :value="$product->stockValue()" /></td>
                                    <td class="text-right">
                                        <x-dropdown width="w-44">
                                            <x-slot:trigger>
                                                <button type="button" class="btn btn-tertiary btn-sm btn-icon" aria-label="Actions for {{ $product->name }}"><x-icon name="dots" class="h-4 w-4" /></button>
                                            </x-slot:trigger>
                                            <button type="button" class="menu-item" @click="openPurchase({{ $payload }})"><x-icon name="inbox-in" class="h-4 w-4" /> Stock in</button>
                                            <button type="button" class="menu-item" @click="openAdjust({{ $payload }})"><x-icon name="sliders" class="h-4 w-4" /> Adjust stock</button>
                                            <button type="button" class="menu-item" @click="openEditProduct({{ $payload }})"><x-icon name="pencil" class="h-4 w-4" /> Edit product</button>
                                            <div class="menu-sep"></div>
                                            <button type="button" class="menu-item menu-item-danger" @click="openDeleteConfirm({{ $payload }})"><x-icon name="trash" class="h-4 w-4" /> Delete</button>
                                        </x-dropdown>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Phones --}}
                <div class="list md:hidden">
                    @foreach ($products as $product)
                        @php $isLow = $product->isLowStock(); @endphp
                        <button type="button" @click="openActions({{ \Illuminate\Support\Js::from($payloadFor($product)) }})"
                            x-show="matches({{ \Illuminate\Support\Js::from($product->name) }}, {{ $isLow ? 'true' : 'false' }})"
                            class="list-row list-row-link w-full text-left">
                            <span class="avatar {{ ['', 'avatar-mint', 'avatar-marigold', 'avatar-coral'][$loop->index % 4] }} h-10 w-10 text-sm">{{ mb_strtoupper(mb_substr($product->name, 0, 1)) }}</span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-medium text-fg">{{ $product->name }}</span>
                                <span class="num mt-0.5 block truncate text-[0.8125rem] text-fg-3">
                                    Sell <x-money :value="$product->sell_price" :decimals="2" /> · Cost <x-money :value="$product->cost_price" :decimals="2" />
                                </span>
                            </span>
                            <span class="text-right">
                                <span class="num block text-sm font-semibold {{ $isLow ? 'text-warn' : 'text-fg' }}">{{ number_format($product->quantity) }}</span>
                                <span class="text-[0.8125rem] {{ $isLow ? 'font-medium text-warn' : 'text-fg-3' }}">{{ $isLow ? 'Low stock' : 'units' }}</span>
                            </span>
                        </button>
                    @endforeach
                </div>

                <p x-show="query || onlyLow" x-cloak class="border-t border-line px-5 py-3 text-[0.8125rem] text-fg-3">
                    Showing filtered results ·
                    <button type="button" @click="query = ''; onlyLow = false" class="font-medium text-brand-fg hover:underline">Clear filters</button>
                </p>
            @else
                <x-empty who="crate" title="No products yet" body="Add your first product to track quantity, value and low-stock alerts.">
                    <button type="button" @click="openAddProduct()" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" stroke="2" /> Add product</button>
                </x-empty>
            @endif
        </section>


        {{-- Product actions (phones) --}}
        <x-sheet show="showActions" title-text="active ? active.name : ''" title="Product"
            subtitle-text="active ? `${active.quantity} units in stock` : ''">
            <div class="grid grid-cols-2 gap-2">
                <button type="button" @click="fromActions('openPurchase')" class="card flex flex-col items-start gap-3 p-3.5 text-left transition active:scale-[0.98]">
                    <span class="icon-tile icon-tile-pos"><x-icon name="inbox-in" class="h-4 w-4" /></span>
                    <span><span class="block text-sm font-medium text-fg">Stock in</span><span class="text-[0.8125rem] text-fg-3">Record a purchase</span></span>
                </button>
                <button type="button" @click="fromActions('openAdjust')" class="card flex flex-col items-start gap-3 p-3.5 text-left transition active:scale-[0.98]">
                    <span class="icon-tile icon-tile-warn"><x-icon name="sliders" class="h-4 w-4" /></span>
                    <span><span class="block text-sm font-medium text-fg">Adjust</span><span class="text-[0.8125rem] text-fg-3">Damage or correction</span></span>
                </button>
            </div>
            <div class="mt-2 grid grid-cols-2 gap-2">
                <button type="button" @click="fromActions('openEditProduct')" class="btn btn-secondary"><x-icon name="pencil" class="h-4 w-4" /> Edit</button>
                <button type="button" @click="fromActions('openDeleteConfirm')" class="btn btn-secondary !text-neg"><x-icon name="trash" class="h-4 w-4" /> Delete</button>
            </div>
        </x-sheet>

        {{-- Add / edit product --}}
        <x-sheet show="showProductModal" title-text="productForm.mode === 'edit' ? 'Edit product' : 'Add product'" title="Product"
            subtitle-text="productForm.mode === 'edit' ? 'Update pricing and alert level.' : 'Add something you sell to start tracking it.'">
            <form method="POST" x-bind:action="productFormAction()" class="space-y-4" @submit="submitting = true">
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
                            <span class="field-prefix">₹</span>
                            <input id="p-cost" type="number" name="cost_price" x-model="productForm.cost_price" required step="0.01" min="0" inputmode="decimal" placeholder="0.00" class="input input-prefix num">
                        </div>
                    </div>
                    <div>
                        <label for="p-sell" class="label">Sell price</label>
                        <div class="relative">
                            <span class="field-prefix">₹</span>
                            <input id="p-sell" type="number" name="sell_price" x-model="productForm.sell_price" required step="0.01" min="0" inputmode="decimal" placeholder="0.00" class="input input-prefix num">
                        </div>
                    </div>
                </div>
                <p class="hint -mt-2" x-show="parseFloat(productForm.sell_price) > 0 && productForm.cost_price !== ''"
                    x-text="`Margin ${Math.round(((productForm.sell_price - productForm.cost_price) / productForm.sell_price) * 100)}% · ₹${(productForm.sell_price - productForm.cost_price).toFixed(2)} per unit`"></p>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="p-threshold" class="label">Low-stock alert</label>
                        <input id="p-threshold" type="number" name="low_stock_threshold" x-model="productForm.low_stock_threshold" required min="0" step="1" inputmode="numeric" class="input num">
                        <p class="hint">Warn below this many units</p>
                    </div>
                    <div x-show="productForm.mode === 'create'">
                        <label for="p-opening" class="label">Opening stock <span class="optional">(optional)</span></label>
                        <input id="p-opening" type="number" name="opening_quantity" x-model="productForm.opening_quantity" min="0" step="1" inputmode="numeric" placeholder="0" class="input num">
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                    <button type="button" @click="closeAll()" class="btn btn-secondary hidden sm:inline-flex">Cancel</button>
                    <button type="submit" :disabled="submitting" class="btn btn-primary btn-lg">
                        <span x-text="submitting ? 'Saving…' : (productForm.mode === 'edit' ? 'Save changes' : 'Add product')">Save</span>
                    </button>
                </div>
            </form>
        </x-sheet>

        {{-- Stock in --}}
        <x-sheet show="showPurchaseModal" title="Stock in" subtitle-text="purchaseForm.productName">
            <form method="POST" x-bind:action="purchaseFormAction()" class="space-y-4" @submit="submitting = true">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="pu-qty" class="label">Quantity received</label>
                        <input id="pu-qty" type="number" name="quantity" x-model="purchaseForm.quantity" required min="1" step="1" inputmode="numeric" placeholder="0" class="input num font-semibold">
                    </div>
                    <div>
                        <label for="pu-cost" class="label">Cost per unit</label>
                        <div class="relative">
                            <span class="field-prefix">₹</span>
                            <input id="pu-cost" type="number" name="unit_cost" x-model="purchaseForm.unit_cost" required min="0" step="0.01" inputmode="decimal" placeholder="0.00" class="input input-prefix num font-semibold">
                        </div>
                    </div>
                </div>
                <div class="flex items-center justify-between rounded-lg border border-line bg-surface-2 px-3.5 py-2.5 text-sm">
                    <span class="text-fg-2">Purchase total</span>
                    <span class="num font-semibold text-fg" x-text="purchaseTotal()"></span>
                </div>
                <div>
                    <label for="pu-date" class="label">Date</label>
                    <input id="pu-date" type="date" name="date" x-model="purchaseForm.date" required class="input">
                </div>
                <div>
                    <label for="pu-note" class="label">Note <span class="optional">(optional)</span></label>
                    <input id="pu-note" type="text" name="note" x-model="purchaseForm.note" placeholder="e.g. Supplier name" class="input">
                </div>
                <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                    <button type="button" @click="closeAll()" class="btn btn-secondary hidden sm:inline-flex">Cancel</button>
                    <button type="submit" :disabled="submitting" class="btn btn-primary btn-lg">
                        <span x-text="submitting ? 'Saving…' : 'Add stock'">Add stock</span>
                    </button>
                </div>
            </form>
        </x-sheet>

        {{-- Adjust --}}
        <x-sheet show="showAdjustModal" title="Adjust stock" subtitle-text="adjustForm.productName">
            <form method="POST" x-bind:action="adjustFormAction()" class="space-y-4" @submit="submitting = true">
                @csrf
                <input type="hidden" name="quantity" :value="adjustSignedQuantity()">

                <div>
                    <div class="segmented flex w-full" role="radiogroup" aria-label="Adjustment direction">
                        <button type="button" role="radio" @click="adjustForm.direction = 'remove'" :aria-checked="adjustForm.direction === 'remove'"
                            :class="adjustForm.direction === 'remove' ? 'segment-active !bg-[#c32a1f] !text-white' : ''" class="segment flex-1">
                            <x-icon name="minus" class="h-4 w-4" /> Remove
                        </button>
                        <button type="button" role="radio" @click="adjustForm.direction = 'add'" :aria-checked="adjustForm.direction === 'add'"
                            :class="adjustForm.direction === 'add' ? 'segment-active !bg-[#0b7a54] !text-white' : ''" class="segment flex-1">
                            <x-icon name="plus" class="h-4 w-4" /> Add
                        </button>
                    </div>
                    <p class="hint" x-text="adjustForm.direction === 'remove' ? 'For damage, loss or expiry.' : 'To correct a miscount.'"></p>
                </div>

                <div>
                    <label for="ad-qty" class="label">Quantity</label>
                    <input id="ad-qty" type="number" x-model="adjustForm.quantity" required min="1" step="1" inputmode="numeric" placeholder="0" class="input num font-semibold">
                </div>
                <div>
                    <label for="ad-date" class="label">Date</label>
                    <input id="ad-date" type="date" name="date" x-model="adjustForm.date" required class="input">
                </div>
                <div>
                    <label for="ad-note" class="label">Reason <span class="optional">(optional)</span></label>
                    <input id="ad-note" type="text" name="note" x-model="adjustForm.note" placeholder="e.g. Damaged in transit" class="input">
                </div>
                <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                    <button type="button" @click="closeAll()" class="btn btn-secondary hidden sm:inline-flex">Cancel</button>
                    <button type="submit" :disabled="submitting" class="btn btn-primary btn-lg">
                        <span x-text="submitting ? 'Saving…' : 'Save adjustment'">Save adjustment</span>
                    </button>
                </div>
            </form>
        </x-sheet>

        {{-- Delete --}}
        <x-sheet show="showDeleteConfirm" max-width="sm:max-w-sm">
            <div class="flex gap-3.5 pt-5 sm:pt-6">
                <span class="icon-tile icon-tile-neg h-9 w-9 rounded-full"><x-icon name="warning" class="h-4 w-4" /></span>
                <div>
                    <h2 class="text-[0.9375rem] font-semibold text-fg">Delete product?</h2>
                    <p class="mt-1 text-sm leading-relaxed text-fg-2">
                        <span class="font-medium text-fg" x-text="deleteTarget.name"></span> and its stock history will be permanently removed.
                    </p>
                </div>
            </div>
            <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <button type="button" @click="closeAll()" class="btn btn-secondary">Cancel</button>
                <form method="POST" x-bind:action="deleteFormAction()">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-destructive w-full">Delete product</button>
                </form>
            </div>
        </x-sheet>
    </div>
</x-app-layout>
