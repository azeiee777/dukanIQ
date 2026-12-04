<x-app-layout>
    @php
        $defaultDate = now()->format('Y-m-d');
        // "You gave" = money/goods going out from you (given, paid) → balance up.
        // "You got"  = coming in to you (received, taken)            → balance down.
        $typeMeta = [
            'given' => ['label' => 'Credit given', 'side' => 'gave', 'icon' => 'arrow-out'],
            'paid' => ['label' => 'Payment made', 'side' => 'gave', 'icon' => 'arrow-out'],
            'received' => ['label' => 'Payment received', 'side' => 'got', 'icon' => 'arrow-in'],
            'taken' => ['label' => 'Credit taken', 'side' => 'got', 'icon' => 'arrow-in'],
        ];
        $balance = (float) $balance;
        $initials = collect(preg_split('/\s+/', trim($party->name)))->filter()->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
        $entries = collect($ledger)->pluck('entry');
        $sumOf = fn ($type) => (float) $entries->where('type', $type)->sum('amount');
        $state = $balance > 0 ? 'get' : ($balance < 0 ? 'give' : 'settled');
    @endphp

    <script>
        function partyLedger(config) {
            return {
                showEntryModal: false,
                showDeletePartyConfirm: false,
                showEditPartyModal: config.openEditParty,
                submitting: false,
                entriesUrl: config.entriesUrl,
                partyUrl: config.partyUrl,
                defaultDate: config.defaultDate,
                entryForm: { type: 'given', amount: '', date: config.defaultDate, note: '' },
                editPartyForm: { name: config.partyName, phone: config.partyPhone, notes: config.partyNotes },
                typeLabels: {
                    given: 'You gave credit',
                    taken: 'You took credit',
                    received: 'They paid you',
                    paid: 'You paid them',
                },
                typeHints: {
                    given: 'Goods or money given on credit. They will owe you more.',
                    taken: 'Goods or money taken on credit. You will owe them more.',
                    received: 'Money received from them. Reduces what they owe.',
                    paid: 'Money you paid them. Reduces what you owe.',
                },
                isPositive() {
                    return ['given', 'received'].includes(this.entryForm.type);
                },
                openAddEntry(type) {
                    this.entryForm = { type, amount: '', date: this.defaultDate, note: '' };
                    this.submitting = false;
                    this.showEntryModal = true;
                },
                openEditParty() {
                    this.submitting = false;
                    this.showEditPartyModal = true;
                },
                closeAll() {
                    this.showEntryModal = false;
                    this.showDeletePartyConfirm = false;
                    this.showEditPartyModal = false;
                },
            };
        }
    </script>

    <div x-data="partyLedger({
        entriesUrl: {{ \Illuminate\Support\Js::from(route('udhari.entries.store', $party->id)) }},
        partyUrl: {{ \Illuminate\Support\Js::from(route('udhari.parties.update', $party->id)) }},
        defaultDate: {{ \Illuminate\Support\Js::from($defaultDate) }},
        partyName: {{ \Illuminate\Support\Js::from(old('name', $party->name)) }},
        partyPhone: {{ \Illuminate\Support\Js::from(old('phone', $party->phone)) }},
        partyNotes: {{ \Illuminate\Support\Js::from(old('notes', $party->notes)) }},
        openEditParty: {{ $errors->has('name') || $errors->has('phone') || $errors->has('notes') ? 'true' : 'false' }}
    })" x-on:keydown.escape.window="closeAll()" class="animate-fade-in">

        <x-page-header :title="$party->name" :description="collect([$party->phone, $party->notes])->filter()->implode(' · ') ?: null"
            :breadcrumbs="[['label' => 'Udhari', 'url' => route('udhari.index')], ['label' => $party->name]]">
            <x-slot:actions>
                @if ($party->phone)
                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $party->phone) }}" class="btn btn-secondary"><x-icon name="phone" class="h-4 w-4" /> Call</a>
                @endif
                <x-dropdown width="w-44">
                    <x-slot:trigger>
                        <button type="button" class="btn btn-secondary btn-icon" aria-label="More actions"><x-icon name="dots" class="h-4 w-4" /></button>
                    </x-slot:trigger>
                    <button type="button" class="menu-item" @click="openEditParty()"><x-icon name="pencil" class="h-4 w-4" /> Edit party</button>
                    <div class="menu-sep"></div>
                    <form method="POST" action="{{ route('udhari.parties.destroy', $party->id) }}"
                        data-confirm="{{ $party->name }} and their entire ledger history will be permanently removed."
                        data-confirm-title="Delete this party?" data-confirm-action="Delete party">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="menu-item menu-item-danger"><x-icon name="trash" class="h-4 w-4" /> Delete party</button>
                    </form>
                </x-dropdown>
            </x-slot:actions>
        </x-page-header>

        @if ($errors->any())
            <div class="alert alert-neg mb-5" role="alert">
                <x-icon name="alert-circle" class="mt-0.5 h-4 w-4" />
                <ul class="space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid gap-4 lg:gap-6 xl:grid-cols-12">
            <div class="grid min-w-0 content-start gap-4 md:grid-cols-2 lg:gap-6 xl:col-span-4 xl:grid-cols-1">
                {{-- Balance --}}
                <section class="card overflow-hidden" aria-labelledby="balance-heading">
                    <div class="card-body">
                        <div class="flex items-center gap-3">
                            <span class="avatar h-10 w-10 text-sm">{{ $initials }}</span>
                            <div>
                                <p id="balance-heading" class="text-[0.8125rem] font-medium text-fg-2">
                                    {{ $state === 'get' ? "You'll get" : ($state === 'give' ? "You'll give" : 'Balance') }}
                                </p>
                                <p class="metric {{ $state === 'get' ? 'text-pos' : ($state === 'give' ? 'text-neg' : '') }}"><x-money :value="abs($balance)" :decimals="2" /></p>
                            </div>
                        </div>
                        <p class="mt-3 text-xs text-fg-3">
                            {{ $state === 'get' ? $party->name . ' owes you this amount.' : ($state === 'give' ? 'You owe ' . $party->name . ' this amount.' : 'All settled — nothing pending either way.') }}
                        </p>
                    </div>
                    <div class="grid grid-cols-2 border-t border-line text-sm">
                        @foreach ([['Credit given', 'given'], ['Payments received', 'received'], ['Credit taken', 'taken'], ['Payments made', 'paid']] as $i => [$label, $type])
                            <div class="px-4 py-3 sm:px-5 {{ $i % 2 ? 'border-l border-line' : '' }} {{ $i > 1 ? 'border-t border-line' : '' }}">
                                <p class="text-xs text-fg-3">{{ $label }}</p>
                                <p class="num mt-0.5 font-medium text-fg"><x-money :value="$sumOf($type)" /></p>
                            </div>
                        @endforeach
                    </div>
                </section>

                {{-- Record --}}
                <section class="card" aria-labelledby="record-heading">
                    <div class="card-head"><h2 id="record-heading" class="card-title">Record an entry</h2></div>
                    <div class="grid grid-cols-2 gap-2 p-3">
                        @foreach ([
                            ['given', 'You gave', 'On credit', 'pos', 'arrow-out'],
                            ['received', 'You got', 'They paid you', 'pos', 'arrow-in'],
                            ['taken', 'You took', 'Borrowed', 'neg', 'arrow-in'],
                            ['paid', 'You paid', 'Paid them back', 'neg', 'arrow-out'],
                        ] as [$type, $label, $hint, $tone, $icon])
                            <button type="button" @click="openAddEntry('{{ $type }}')"
                                class="flex items-center gap-2.5 rounded-lg border border-line p-2.5 text-left transition hover:border-line-strong hover:bg-surface-2 active:scale-[0.98]">
                                <span class="icon-tile icon-tile-{{ $tone }}"><x-icon :name="$icon" class="h-4 w-4" stroke="2" /></span>
                                <span class="min-w-0">
                                    <span class="block text-sm font-medium text-fg">{{ $label }}</span>
                                    <span class="block truncate text-2xs text-fg-3">{{ $hint }}</span>
                                </span>
                            </button>
                        @endforeach
                    </div>
                </section>
            </div>

            {{-- Ledger --}}
            <section class="card overflow-hidden md:overflow-visible xl:col-span-8" aria-labelledby="history-heading">
                <div class="card-head">
                    <h2 id="history-heading" class="card-title">Ledger <span class="ml-1 font-normal text-fg-3">{{ count($ledger) }}</span></h2>
                </div>

                @if (count($ledger))
                    <div class="table-wrap hidden md:block">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th scope="col" class="w-28">Date</th>
                                    <th scope="col">Details</th>
                                    <th scope="col" class="w-28 text-right">You gave</th>
                                    <th scope="col" class="w-28 text-right">You got</th>
                                    <th scope="col" class="w-32 text-right">Balance</th>
                                    <th scope="col" class="w-12"><span class="sr-only">Actions</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($ledger as $row)
                                    @php $entry = $row['entry']; $meta = $typeMeta[$entry->type]; $running = (float) $row['running_balance']; @endphp
                                    <tr class="group">
                                        <td class="num whitespace-nowrap text-fg-2">{{ $entry->date->format('d M Y') }}</td>
                                        <td class="max-w-0">
                                            <span class="block truncate font-medium text-fg">{{ $meta['label'] }}</span>
                                            @if ($entry->note)<span class="block truncate text-xs text-fg-3">{{ $entry->note }}</span>@endif
                                        </td>
                                        <td class="col-num {{ $meta['side'] === 'gave' ? 'font-medium text-fg' : 'text-fg-3' }}">
                                            @if ($meta['side'] === 'gave')<x-money :value="$entry->amount" :decimals="2" />@else — @endif
                                        </td>
                                        <td class="col-num {{ $meta['side'] === 'got' ? 'font-medium text-fg' : 'text-fg-3' }}">
                                            @if ($meta['side'] === 'got')<x-money :value="$entry->amount" :decimals="2" />@else — @endif
                                        </td>
                                        <td class="col-num">
                                            <span class="font-medium {{ $running > 0 ? 'text-pos' : ($running < 0 ? 'text-neg' : 'text-fg-3') }}"><x-money :value="abs($running)" :decimals="2" /></span>
                                            <span class="ml-1 text-2xs text-fg-3">{{ $running > 0 ? 'get' : ($running < 0 ? 'give' : '') }}</span>
                                        </td>
                                        <td class="text-right">
                                            <form action="{{ route('udhari.entries.destroy', $entry->id) }}" method="POST"
                                                data-confirm="This {{ strtolower($meta['label']) }} of ₹{{ number_format($entry->amount, 2) }} will be removed and the balance recalculated."
                                                data-confirm-title="Remove entry?" data-confirm-action="Remove"
                                                class="opacity-0 transition-opacity focus-within:opacity-100 group-hover:opacity-100">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-tertiary btn-sm btn-icon hover:!text-neg" aria-label="Remove entry from {{ $entry->date->format('d M Y') }}">
                                                    <x-icon name="trash" class="h-4 w-4" />
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="list md:hidden">
                        @foreach ($ledger as $row)
                            @php $entry = $row['entry']; $meta = $typeMeta[$entry->type]; $running = (float) $row['running_balance']; @endphp
                            <div class="list-row">
                                <span class="icon-tile {{ $meta['side'] === 'gave' ? 'icon-tile-neutral' : 'icon-tile-neutral' }} h-9 w-9">
                                    <x-icon :name="$meta['icon']" class="h-4 w-4" stroke="2" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium text-fg">{{ $meta['label'] }}</p>
                                    <p class="mt-0.5 truncate text-xs text-fg-3">{{ $entry->date->format('d M Y') }}@if ($entry->note) · {{ $entry->note }}@endif</p>
                                </div>
                                <div class="text-right">
                                    <p class="num text-sm font-semibold text-fg">{{ $meta['side'] === 'gave' ? '+' : '−' }}<x-money :value="$entry->amount" :decimals="2" /></p>
                                    <p class="num text-2xs {{ $running > 0 ? 'text-pos' : ($running < 0 ? 'text-neg' : 'text-fg-3') }}">Bal <x-money :value="abs($running)" :decimals="2" /></p>
                                </div>
                                <form action="{{ route('udhari.entries.destroy', $entry->id) }}" method="POST"
                                    data-confirm="This {{ strtolower($meta['label']) }} of ₹{{ number_format($entry->amount, 2) }} will be removed and the balance recalculated."
                                    data-confirm-title="Remove entry?" data-confirm-action="Remove">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-tertiary btn-icon -mr-2 text-fg-3" aria-label="Remove entry from {{ $entry->date->format('d M Y') }}">
                                        <x-icon name="trash" class="h-4 w-4" />
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @else
                    <x-empty icon="clock" title="No entries yet" body="Use “Record an entry” to add the first credit or payment." />
                @endif
            </section>
        </div>

        {{-- Add entry --}}
        <x-sheet show="showEntryModal" title-text="typeLabels[entryForm.type]" title="New entry" subtitle-text="typeHints[entryForm.type]">
            <form method="POST" x-bind:action="entriesUrl" class="space-y-4" @submit="submitting = true">
                @csrf
                <input type="hidden" name="type" x-model="entryForm.type">
                <div>
                    <label for="e-amount" class="label">Amount</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xl font-medium text-fg-3">₹</span>
                        <input id="e-amount" type="number" name="amount" x-model="entryForm.amount" required step="0.01" min="0.01" inputmode="decimal" placeholder="0" class="input input-amount">
                    </div>
                </div>
                <div>
                    <label for="e-date" class="label">Date</label>
                    <input id="e-date" type="date" name="date" x-model="entryForm.date" required class="input">
                </div>
                <div>
                    <label for="e-note" class="label">Note <span class="optional">(optional)</span></label>
                    <input id="e-note" type="text" name="note" x-model="entryForm.note" placeholder="e.g. For groceries" class="input">
                </div>
                <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                    <button type="button" @click="closeAll()" class="btn btn-secondary hidden sm:inline-flex">Cancel</button>
                    <button type="submit" :disabled="submitting" class="btn btn-primary btn-lg sm:h-9 sm:px-4 sm:text-sm">
                        <span x-text="submitting ? 'Saving…' : 'Save entry'">Save entry</span>
                    </button>
                </div>
            </form>
        </x-sheet>

        {{-- Edit party --}}
        <x-sheet show="showEditPartyModal" title="Edit party">
            <form method="POST" x-bind:action="partyUrl" class="space-y-4" @submit="submitting = true">
                @csrf
                @method('PUT')
                <div>
                    <label for="ep-name" class="label">Name</label>
                    <input id="ep-name" type="text" name="name" x-model="editPartyForm.name" required class="input">
                </div>
                <div>
                    <label for="ep-phone" class="label">Phone <span class="optional">(optional)</span></label>
                    <div class="relative">
                        <x-icon name="phone" class="field-icon" />
                        <input id="ep-phone" type="tel" name="phone" x-model="editPartyForm.phone" inputmode="tel" class="input input-icon num">
                    </div>
                </div>
                <div>
                    <label for="ep-notes" class="label">Notes <span class="optional">(optional)</span></label>
                    <input id="ep-notes" type="text" name="notes" x-model="editPartyForm.notes" class="input">
                </div>
                <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                    <button type="button" @click="closeAll()" class="btn btn-secondary hidden sm:inline-flex">Cancel</button>
                    <button type="submit" :disabled="submitting" class="btn btn-primary btn-lg sm:h-9 sm:px-4 sm:text-sm">
                        <span x-text="submitting ? 'Saving…' : 'Save changes'">Save changes</span>
                    </button>
                </div>
            </form>
        </x-sheet>
    </div>
</x-app-layout>
