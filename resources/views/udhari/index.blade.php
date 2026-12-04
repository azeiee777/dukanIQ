<x-app-layout>
    @php
        $net = (float) $totals['net'];
        $rows = $parties->map(function ($party) {
            $balance = (float) $party->balance();
            return [
                'party' => $party,
                'balance' => $balance,
                'side' => $balance > 0 ? 'get' : ($balance < 0 ? 'give' : 'settled'),
                'initials' => collect(preg_split('/\s+/', trim($party->name)))->filter()->take(2)
                    ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode(''),
            ];
        });
        $counts = $rows->countBy('side');
        $sideMeta = [
            'get' => ['label' => "You'll get", 'badge' => 'badge-pos', 'text' => 'text-pos'],
            'give' => ['label' => "You'll give", 'badge' => 'badge-neg', 'text' => 'text-neg'],
            'settled' => ['label' => 'Settled', 'badge' => 'badge-neutral', 'text' => 'text-fg-3'],
        ];
    @endphp

    <script>
        function udhariPage(config) {
            return {
                showPartyModal: config.openModal,
                submitting: false,
                query: '',
                filter: 'all',
                partiesBaseUrl: config.partiesBaseUrl,
                partyForm: { ...config.oldParty },
                matches(name, phone, side) {
                    if (this.filter !== 'all' && this.filter !== side) return false;
                    const q = this.query.trim().toLowerCase();
                    return !q || name.toLowerCase().includes(q) || (phone || '').includes(q);
                },
                openAddParty() {
                    this.partyForm = { name: '', phone: '', notes: '' };
                    this.submitting = false;
                    this.showPartyModal = true;
                },
                closeAll() {
                    this.showPartyModal = false;
                },
            };
        }
    </script>

    <div x-data="udhariPage({
        partiesBaseUrl: {{ \Illuminate\Support\Js::from(url('/udhari/parties')) }},
        openModal: {{ $errors->any() ? 'true' : 'false' }},
        oldParty: {{ \Illuminate\Support\Js::from(['name' => old('name', ''), 'phone' => old('phone', ''), 'notes' => old('notes', '')]) }}
    })" x-on:keydown.escape.window="closeAll()" class="animate-fade-in">

        <x-page-header title="Udhari" description="Credit you've given and taken — every customer and supplier balance in one place.">
            <x-slot:actions>
                <a href="{{ route('udhari.export') }}" class="btn btn-secondary"><x-icon name="download" class="h-4 w-4" /> Export</a>
                <button type="button" @click="openAddParty()" class="btn btn-primary hidden sm:inline-flex">
                    <x-icon name="plus" class="h-4 w-4" stroke="2" /> Add party
                </button>
            </x-slot:actions>
        </x-page-header>

        <section class="grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4" aria-label="Udhari summary">
            <x-stat label="You'll get" icon="arrow-in" tone="pos" :hint="($counts['get'] ?? 0) . ' ' . \Illuminate\Support\Str::plural('party', $counts['get'] ?? 0) . ' owe you'">
                <span class="text-pos"><x-money :value="$totals['receivable']" /></span>
            </x-stat>
            <x-stat label="You'll give" icon="arrow-out" tone="neg" :hint="'You owe ' . ($counts['give'] ?? 0) . ' ' . \Illuminate\Support\Str::plural('party', $counts['give'] ?? 0)">
                <span class="text-neg"><x-money :value="$totals['payable']" /></span>
            </x-stat>
            <x-stat label="Net position" icon="scale" :tone="$net < 0 ? 'neg' : 'brand'" :hint="$net > 0 ? 'More owed to you than you owe' : ($net < 0 ? 'You owe more than you are owed' : 'Everything balances out')">
                <span class="{{ $net < 0 ? 'text-neg' : '' }}">{{ $net > 0 ? '+' : '' }}<x-money :value="$net" /></span>
            </x-stat>
            <x-stat label="Parties" icon="users" tone="neutral" :hint="($counts['settled'] ?? 0) . ' settled'">
                {{ $parties->count() }}
            </x-stat>
        </section>

        <section class="card mt-4 overflow-hidden lg:mt-6" aria-labelledby="parties-heading">
            <div class="card-head flex-wrap">
                <h2 id="parties-heading" class="card-title">Parties <span class="ml-1 font-normal text-fg-3">{{ $parties->count() }}</span></h2>
                @if ($parties->count())
                    <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:items-center">
                        <div class="relative sm:w-56">
                            <x-icon name="search" class="field-icon" />
                            <input type="search" x-model="query" placeholder="Search name or phone" class="input input-icon h-9 sm:h-8" aria-label="Search parties">
                        </div>
                        <div class="-mx-4 overflow-x-auto px-4 no-scrollbar sm:mx-0 sm:px-0">
                            <div class="segmented" role="tablist" aria-label="Filter by balance">
                                @foreach (['all' => 'All', 'get' => "You'll get", 'give' => "You'll give", 'settled' => 'Settled'] as $key => $label)
                                    <button type="button" role="tab" @click="filter = '{{ $key }}'" :class="filter === '{{ $key }}' ? 'segment-active' : ''" class="segment h-8 px-2.5 text-xs sm:h-7">{{ $label }}</button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            @if ($parties->count())
                <div class="hidden overflow-x-auto md:block">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th scope="col">Party</th>
                                <th scope="col">Phone</th>
                                <th scope="col" class="w-32">Status</th>
                                <th scope="col" class="w-36 text-right">Balance</th>
                                <th scope="col" class="w-10"><span class="sr-only">Open</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                @php $party = $row['party']; $meta = $sideMeta[$row['side']]; $url = route('udhari.parties.show', $party->id); @endphp
                                <tr class="cursor-pointer" onclick="window.location='{{ $url }}'"
                                    x-show="matches({{ \Illuminate\Support\Js::from($party->name) }}, {{ \Illuminate\Support\Js::from((string) $party->phone) }}, '{{ $row['side'] }}')">
                                    <td class="max-w-0">
                                        <a href="{{ $url }}" class="flex items-center gap-3">
                                            <span class="avatar h-8 w-8 text-xs">{{ $row['initials'] }}</span>
                                            <span class="min-w-0">
                                                <span class="block truncate font-medium text-fg">{{ $party->name }}</span>
                                                @if ($party->notes)<span class="block truncate text-xs text-fg-3">{{ $party->notes }}</span>@endif
                                            </span>
                                        </a>
                                    </td>
                                    <td class="num text-fg-2">{{ $party->phone ?: '—' }}</td>
                                    <td><span class="badge {{ $meta['badge'] }}">{{ $meta['label'] }}</span></td>
                                    <td class="col-num font-medium {{ $meta['text'] }}"><x-money :value="abs($row['balance'])" :decimals="2" /></td>
                                    <td class="text-fg-3"><x-icon name="chevron-right" class="h-4 w-4" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="list md:hidden">
                    @foreach ($rows as $row)
                        @php $party = $row['party']; $meta = $sideMeta[$row['side']]; @endphp
                        <a href="{{ route('udhari.parties.show', $party->id) }}" class="list-row list-row-link"
                            x-show="matches({{ \Illuminate\Support\Js::from($party->name) }}, {{ \Illuminate\Support\Js::from((string) $party->phone) }}, '{{ $row['side'] }}')">
                            <span class="avatar h-9 w-9 text-xs">{{ $row['initials'] }}</span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-medium text-fg">{{ $party->name }}</span>
                                <span class="num mt-0.5 block truncate text-xs text-fg-3">{{ $party->phone ?: ($party->notes ?: 'No phone') }}</span>
                            </span>
                            <span class="text-right">
                                @if ($row['side'] === 'settled')
                                    <span class="badge badge-neutral">Settled</span>
                                @else
                                    <span class="num block text-sm font-semibold {{ $meta['text'] }}"><x-money :value="abs($row['balance'])" :decimals="fmod(abs($row['balance']), 1) ? 2 : 0" /></span>
                                    <span class="text-2xs text-fg-3">{{ $meta['label'] }}</span>
                                @endif
                            </span>
                        </a>
                    @endforeach
                </div>
            @else
                <x-empty icon="users" title="No parties yet" body="Add a customer or supplier to start tracking credit given or taken.">
                    <button type="button" @click="openAddParty()" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" stroke="2" /> Add party</button>
                </x-empty>
            @endif
        </section>

        <button type="button" @click="openAddParty()" x-show="!showPartyModal" class="fab sm:hidden" aria-label="Add party">
            <x-icon name="plus" class="h-5 w-5" stroke="2.2" /> Party
        </button>

        <x-sheet show="showPartyModal" title="Add party" subtitle="A customer or supplier you give or take credit from.">
            @if ($errors->any())
                <div class="alert alert-neg mb-4">
                    <x-icon name="alert-circle" class="mt-0.5 h-4 w-4" />
                    <ul class="space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('udhari.parties.store') }}" class="space-y-4" @submit="submitting = true">
                @csrf
                <div>
                    <label for="party-name" class="label">Name</label>
                    <input id="party-name" type="text" name="name" x-model="partyForm.name" required placeholder="e.g. Ramesh Kirana" class="input" autocomplete="off">
                </div>
                <div>
                    <label for="party-phone" class="label">Phone <span class="optional">(optional)</span></label>
                    <div class="relative">
                        <x-icon name="phone" class="field-icon" />
                        <input id="party-phone" type="tel" name="phone" x-model="partyForm.phone" inputmode="tel" placeholder="98765 43210" class="input input-icon num" autocomplete="off">
                    </div>
                </div>
                <div>
                    <label for="party-notes" class="label">Notes <span class="optional">(optional)</span></label>
                    <input id="party-notes" type="text" name="notes" x-model="partyForm.notes" placeholder="e.g. Regular customer" class="input">
                </div>
                <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                    <button type="button" @click="closeAll()" class="btn btn-secondary hidden sm:inline-flex">Cancel</button>
                    <button type="submit" :disabled="submitting" class="btn btn-primary btn-lg sm:h-9 sm:px-4 sm:text-sm">
                        <span x-text="submitting ? 'Saving…' : 'Add party'">Add party</span>
                    </button>
                </div>
            </form>
        </x-sheet>
    </div>
</x-app-layout>
