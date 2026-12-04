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

        @php
            $receivable = (float) $totals['receivable'];
            $payable = (float) $totals['payable'];
            $flow = max(1, $receivable + $payable);
            $toCollect = $rows->where('side', 'get')->sortByDesc('balance')->take(4);
            $toPay = $rows->where('side', 'give')->sortBy('balance')->take(4);
        @endphp
        <section class="dark island" aria-label="Udhari summary">
            <div class="grid lg:grid-cols-[minmax(0,20rem)_minmax(0,1fr)]">
                <div class="island-divider border-b p-5 sm:p-6 lg:border-b-0 lg:border-r">
                    <p class="kicker">Net position</p>
                    <p class="num mt-3 text-[2.375rem] font-semibold leading-none tracking-[-0.035em] sm:text-[2.75rem] {{ $net < 0 ? 'text-neg' : 'text-fg' }}">{{ $net > 0 ? '+' : '' }}<x-money :value="$net" /></p>
                    <p class="mt-2 text-xs text-fg-3">{{ $net > 0 ? 'More is owed to you than you owe' : ($net < 0 ? 'You owe more than you are owed' : 'Everything balances out') }}</p>

                    <div class="mt-6 flex h-2 gap-0.5 overflow-hidden rounded-full" role="img" aria-label="To collect {{ round($receivable / $flow * 100) }}%, to pay {{ round($payable / $flow * 100) }}%">
                        @if ($receivable > 0)<div class="h-full rounded-full bg-chart-pos" style="width: {{ $receivable / $flow * 100 }}%"></div>@endif
                        @if ($payable > 0)<div class="h-full rounded-full bg-chart-neg" style="width: {{ $payable / $flow * 100 }}%"></div>@endif
                        @if ($receivable + $payable <= 0)<div class="h-full w-full rounded-full bg-surface-2"></div>@endif
                    </div>
                    <dl class="mt-4 space-y-3.5 text-sm">
                        <div class="flex items-center justify-between gap-3">
                            <dt class="flex items-center gap-2 text-fg-2"><span class="h-2 w-2 rounded-sm bg-chart-pos"></span> You'll get</dt>
                            <dd class="num font-medium text-fg"><x-money :value="$receivable" /> <span class="ml-1 text-xs font-normal text-fg-3">{{ $counts['get'] ?? 0 }}</span></dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="flex items-center gap-2 text-fg-2"><span class="h-2 w-2 rounded-sm bg-chart-neg"></span> You'll give</dt>
                            <dd class="num font-medium text-fg"><x-money :value="$payable" /> <span class="ml-1 text-xs font-normal text-fg-3">{{ $counts['give'] ?? 0 }}</span></dd>
                        </div>
                        <div class="island-divider flex items-center justify-between gap-3 border-t pt-3.5">
                            <dt class="text-fg-2">Parties</dt>
                            <dd class="num font-medium text-fg">{{ $parties->count() }} <span class="ml-1 text-xs font-normal text-fg-3">{{ $counts['settled'] ?? 0 }} settled</span></dd>
                        </div>
                    </dl>
                </div>

                <div class="grid gap-6 p-5 sm:grid-cols-2 sm:p-6">
                    @foreach ([['Biggest to collect', $toCollect, 'text-pos', 'Nobody owes you right now.'], ['Biggest to pay', $toPay, 'text-neg', "You don't owe anyone right now."]] as [$heading, $list, $tone, $emptyText])
                        <div>
                            <h2 class="card-title mb-3">{{ $heading }}</h2>
                            @if ($list->count())
                                <ul class="space-y-1">
                                    @foreach ($list as $row)
                                        <li>
                                            <a href="{{ route('udhari.parties.show', $row['party']->id) }}" class="-mx-2 flex items-center gap-2.5 rounded-lg px-2 py-1.5 transition-colors hover:bg-surface-2">
                                                <span class="avatar h-7 w-7 text-2xs">{{ $row['initials'] }}</span>
                                                <span class="min-w-0 flex-1 truncate text-sm text-fg">{{ $row['party']->name }}</span>
                                                <span class="num text-sm font-medium {{ $tone }}"><x-money :value="abs($row['balance'])" /></span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="text-sm text-fg-3">{{ $emptyText }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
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
