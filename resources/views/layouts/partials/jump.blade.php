{{-- Ctrl K: go to any page or start a common task from the keyboard. --}}
@php
    $jumps = [
        ['label' => 'New sale or expense', 'hint' => 'Action', 'url' => route('dashboard', ['new' => 1])],
        ['label' => 'Add a product', 'hint' => 'Action', 'url' => route('stock.index', ['new' => 1])],
        ['label' => 'Add a customer or supplier', 'hint' => 'Action', 'url' => route('udhari.index', ['new' => 1])],
        ...array_map(fn ($item) => ['label' => $item['label'], 'hint' => 'Page', 'url' => route($item['route'])], $navItems),
        ['label' => "Today's sales and expenses", 'hint' => 'View', 'url' => route('dashboard', ['date' => 'today'])],
        ['label' => 'All-time report', 'hint' => 'View', 'url' => route('reports.index', ['date' => 'all'])],
    ];
@endphp
<div x-data="jumpBox({{ \Illuminate\Support\Js::from($jumps) }})" @open-jump.window="show()" @keydown.ctrl.k.window.prevent="show()" @keydown.meta.k.window.prevent="show()"
    @keydown.escape.window="open = false" x-show="open" x-cloak class="fixed inset-0 z-[85]" role="dialog" aria-modal="true" aria-label="Search or jump">
    <div class="backdrop" @click="open = false"></div>
    <div class="relative mx-auto mt-[12vh] w-[min(100%-1.75rem,36rem)] overflow-hidden rounded-[1.6rem] bg-surface-3" style="box-shadow: 0 40px 90px -20px rgb(16 16 20 / .5)">
        <div class="flex items-center gap-3 border-b border-line px-5">
            <x-icon name="search" class="h-5 w-5 text-fg-3" />
            <input x-ref="field" type="text" x-model="query" @input="index = 0" @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)" @keydown.enter.prevent="go()"
                placeholder="Where to?" aria-label="Search pages and actions" autocomplete="off" class="min-h-[3.75rem] w-full border-0 bg-transparent p-0 text-lg text-fg placeholder:text-fg-3 focus:ring-0 focus-visible:outline-none">
            <kbd class="badge badge-neutral font-sans">Esc</kbd>
        </div>
        <ul class="max-h-[54vh] overflow-y-auto p-2">
            <template x-for="(item, i) in results()" :key="item.url">
                <li>
                    <a :href="item.url" @mouseenter="index = i" :class="index === i ? 'bg-brand text-white' : 'text-fg'" class="flex min-h-[2.9rem] items-center justify-between gap-4 rounded-xl px-4 font-medium">
                        <span x-text="item.label"></span><span class="text-sm font-normal opacity-75" x-text="item.hint"></span>
                    </a>
                </li>
            </template>
            <li x-show="results().length === 0" class="px-4 py-6 text-center text-fg-2">Nothing matches that.</li>
        </ul>
    </div>
</div>
