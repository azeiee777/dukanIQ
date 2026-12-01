<x-app-layout>
    @php
        $defaultDate = now()->format('Y-m-d');
        $typeMeta = [
            'given' => ['label' => 'Credit given', 'sign' => '+', 'tone' => 'success', 'icon' => 'arrow-out'],
            'received' => ['label' => 'Payment received', 'sign' => '−', 'tone' => 'success', 'icon' => 'arrow-in'],
            'taken' => ['label' => 'Credit taken', 'sign' => '−', 'tone' => 'danger', 'icon' => 'arrow-in'],
            'paid' => ['label' => 'Payment made', 'sign' => '+', 'tone' => 'danger', 'icon' => 'arrow-out'],
        ];
        $balance = (float) $balance;
        $initials = collect(preg_split('/\s+/', trim($party->name)))->filter()->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
        $heroTone = $balance > 0 ? 'hero-card-positive' : ($balance < 0 ? 'hero-card-negative' : '');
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
    })" x-on:keydown.escape.window="closeAll()" class="animate-fade-up">

        <a href="{{ route('udhari.index') }}"
            class="-ml-1 mb-4 inline-flex min-h-[36px] items-center gap-1 rounded-lg pr-2 text-sm font-semibold text-ink-500 transition hover:text-ink-900 dark:text-ink-400 dark:hover:text-white">
            <x-icon name="chevron-left" class="h-4 w-4" /> All parties
        </a>

        @if ($errors->any())
            <div class="alert alert-error mb-5" role="alert">
                <x-icon name="alert-circle" class="mt-0.5 h-4 w-4" />
                <ul class="space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid gap-4 lg:grid-cols-5 lg:gap-6">
            <div class="space-y-4 lg:col-span-2">
                {{-- Party identity --}}
                <div class="card card-pad">
                    <div class="flex items-start gap-4">
                        <span class="tile tile-brand h-14 w-14 rounded-full text-lg">{{ $initials }}</span>
                        <div class="min-w-0 flex-1">
                            <h1 class="truncate text-xl font-extrabold tracking-tight text-ink-900 dark:text-white">{{ $party->name }}</h1>
                            @if ($party->phone)
                                <p class="mt-0.5 text-sm text-ink-500 dark:text-ink-400 tabular-nums">{{ $party->phone }}</p>
                            @endif
                            @if ($party->notes)
                                <p class="mt-1 text-sm text-ink-500 dark:text-ink-400">{{ $party->notes }}</p>
                            @endif
                        </div>
                    </div>
                    <div class="mt-4 grid {{ $party->phone ? 'grid-cols-3' : 'grid-cols-2' }} gap-2">
                        @if ($party->phone)
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $party->phone) }}" class="btn btn-secondary btn-sm min-h-[40px]">
                                <x-icon name="phone" class="h-4 w-4" /> Call
                            </a>
                        @endif
                        <button type="button" @click="openEditParty()" class="btn btn-secondary btn-sm min-h-[40px]">
                            <x-icon name="pencil" class="h-4 w-4" /> Edit
                        </button>
                        <button type="button" @click="showDeletePartyConfirm = true" class="btn btn-secondary btn-sm min-h-[40px] !text-rose-600 dark:!text-rose-400">
                            <x-icon name="trash" class="h-4 w-4" /> Delete
                        </button>
                    </div>
                </div>

                {{-- Balance --}}
                <section class="hero-card {{ $heroTone }}" aria-label="Balance">
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-white/70">
                        {{ $balance == 0 ? 'All settled' : ($balance > 0 ? "You'll get" : "You'll give") }}
                    </p>
                    <p class="amount mt-3 text-4xl leading-none sm:text-[2.75rem]"><x-money :value="abs($balance)" :decimals="2" /></p>
                    <p class="mt-4 text-xs text-white/60">
                        {{ $balance == 0 ? 'No money is pending either way.' : ($balance > 0 ? $party->name . ' owes you this amount.' : 'You owe ' . $party->name . ' this amount.') }}
                    </p>
                </section>

                {{-- Record an entry --}}
                <div class="grid grid-cols-2 gap-3">
                    @foreach ([
                        ['given', 'You gave', 'On credit', 'success', 'arrow-out'],
                        ['received', 'You got', 'They paid', 'success', 'arrow-in'],
                        ['taken', 'You took', 'Borrowed', 'danger', 'arrow-in'],
                        ['paid', 'You paid', 'Paid back', 'danger', 'arrow-out'],
                    ] as [$type, $label, $hint, $tone, $icon])
                        <button type="button" @click="openAddEntry('{{ $type }}')"
                            class="card flex items-center gap-3 p-3.5 text-left transition hover:shadow-card-hover active:scale-[0.98]">
                            <span class="tile tile-{{ $tone }} h-10 w-10 rounded-xl"><x-icon :name="$icon" class="h-4 w-4" stroke="2.2" /></span>
                            <span class="min-w-0">
                                <span class="block text-sm font-bold {{ $tone === 'success' ? 'text-mint-700 dark:text-mint-400' : 'text-rose-700 dark:text-rose-400' }}">{{ $label }}</span>
                                <span class="block truncate text-2xs text-ink-500 dark:text-ink-400">{{ $hint }}</span>
                            </span>
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- History --}}
            <section class="lg:col-span-3" aria-labelledby="history-heading">
                <div class="mb-3 flex items-center justify-between">
                    <h2 id="history-heading" class="flex items-center gap-2 text-lg font-bold tracking-tight text-ink-900 dark:text-white">
                        History <span class="badge badge-neutral tabular-nums">{{ count($ledger) }}</span>
                    </h2>
                </div>

                <div class="card list overflow-hidden">
                    @forelse ($ledger as $row)
                        @php
                            $entry = $row['entry'];
                            $meta = $typeMeta[$entry->type];
                            $running = (float) $row['running_balance'];
                        @endphp
                        <div class="list-row group">
                            <span class="tile tile-{{ $meta['tone'] }}"><x-icon :name="$meta['icon']" stroke="2.2" /></span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-ink-900 dark:text-white">{{ $meta['label'] }}</p>
                                <p class="mt-0.5 truncate text-xs text-ink-500 dark:text-ink-400">
                                    {{ $entry->date->format('d M Y') }}@if ($entry->note) · {{ $entry->note }}@endif
                                </p>
                            </div>
                            <div class="text-right">
                                <p class="amount text-[0.95rem] {{ $meta['tone'] === 'success' ? 'text-mint-600 dark:text-mint-400' : 'text-rose-600 dark:text-rose-400' }}">
                                    {{ $meta['sign'] }}<x-money :value="$entry->amount" :decimals="2" />
                                </p>
                                <p class="text-2xs font-medium text-ink-400 tabular-nums">Bal <x-money :value="abs($running)" :decimals="2" /></p>
                            </div>
                            <form action="{{ route('udhari.entries.destroy', $entry->id) }}" method="POST"
                                onsubmit="return confirm('Remove this entry? This cannot be undone.')"
                                class="transition lg:opacity-0 lg:group-hover:opacity-100 lg:focus-within:opacity-100">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="icon-btn -mr-2 text-ink-400 hover:!bg-rose-50 hover:!text-rose-600 dark:hover:!bg-rose-500/10 dark:hover:!text-rose-400"
                                    title="Remove entry" aria-label="Remove {{ strtolower($meta['label']) }} of {{ $entry->amount }} on {{ $entry->date->format('d M Y') }}">
                                    <x-icon name="trash" class="h-4 w-4" />
                                </button>
                            </form>
                        </div>
                    @empty
                        <div class="flex flex-col items-center px-6 py-14 text-center">
                            <span class="tile tile-neutral mb-4 h-14 w-14 rounded-2xl"><x-icon name="clock" class="h-6 w-6" /></span>
                            <h3 class="text-base font-bold text-ink-900 dark:text-white">No entries yet</h3>
                            <p class="mt-1 max-w-xs text-sm text-ink-500 dark:text-ink-400">Use the buttons to record the first credit or payment.</p>
                        </div>
                    @endforelse
                </div>
            </section>
        </div>

        {{-- Add entry --}}
        <x-sheet show="showEntryModal" title-text="typeLabels[entryForm.type]" title="New entry" subtitle-text="typeHints[entryForm.type]">
            <form method="POST" x-bind:action="entriesUrl" class="space-y-5" @submit="submitting = true">
                @csrf
                <input type="hidden" name="type" x-model="entryForm.type">
                <div>
                    <label for="e-amount" class="label">Amount</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-2xl font-bold text-ink-400">₹</span>
                        <input id="e-amount" type="number" name="amount" x-model="entryForm.amount" required step="0.01" min="0.01" inputmode="decimal" placeholder="0" class="input input-amount">
                    </div>
                </div>
                <div>
                    <label for="e-date" class="label">Date</label>
                    <input id="e-date" type="date" name="date" x-model="entryForm.date" required class="input">
                </div>
                <div>
                    <label for="e-note" class="label">Note <span class="font-normal text-ink-400">(optional)</span></label>
                    <input id="e-note" type="text" name="note" x-model="entryForm.note" placeholder="e.g. For groceries" class="input">
                </div>
                <button type="submit" :disabled="submitting" class="btn btn-lg btn-block" :class="isPositive() ? 'btn-success' : 'btn-danger'">
                    <span x-text="submitting ? 'Saving…' : 'Save entry'">Save entry</span>
                </button>
            </form>
        </x-sheet>

        {{-- Edit party --}}
        <x-sheet show="showEditPartyModal" title="Edit party">
            <form method="POST" x-bind:action="partyUrl" class="space-y-5" @submit="submitting = true">
                @csrf
                @method('PUT')
                <div>
                    <label for="ep-name" class="label">Name</label>
                    <input id="ep-name" type="text" name="name" x-model="editPartyForm.name" required class="input">
                </div>
                <div>
                    <label for="ep-phone" class="label">Phone <span class="font-normal text-ink-400">(optional)</span></label>
                    <div class="relative">
                        <x-icon name="phone" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
                        <input id="ep-phone" type="tel" name="phone" x-model="editPartyForm.phone" inputmode="tel" class="input input-icon">
                    </div>
                </div>
                <div>
                    <label for="ep-notes" class="label">Notes <span class="font-normal text-ink-400">(optional)</span></label>
                    <input id="ep-notes" type="text" name="notes" x-model="editPartyForm.notes" class="input">
                </div>
                <button type="submit" :disabled="submitting" class="btn btn-primary btn-lg btn-block">
                    <span x-text="submitting ? 'Saving…' : 'Update party'">Update party</span>
                </button>
            </form>
        </x-sheet>

        {{-- Delete party --}}
        <x-sheet show="showDeletePartyConfirm" max-width="sm:max-w-sm">
            <div class="pt-4 text-center sm:pt-6">
                <span class="tile tile-danger mx-auto mb-4 h-12 w-12 rounded-2xl"><x-icon name="trash" class="h-5 w-5" /></span>
                <h3 class="text-lg font-bold text-ink-900 dark:text-white">Delete {{ $party->name }}?</h3>
                <p class="mt-1.5 text-sm text-ink-500 dark:text-ink-400">This permanently removes this party and their entire ledger history. This can't be undone.</p>
            </div>
            <div class="mt-6 grid grid-cols-2 gap-3">
                <button type="button" @click="closeAll()" class="btn btn-secondary">Cancel</button>
                <form method="POST" action="{{ route('udhari.parties.destroy', $party->id) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-block">Delete</button>
                </form>
            </div>
        </x-sheet>
    </div>
</x-app-layout>
