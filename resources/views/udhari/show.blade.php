<x-app-layout>
    @php
        $defaultDate = now()->format('Y-m-d');
        $typeMeta = [
            'given' => ['label' => 'Credit Given', 'sign' => '+', 'color' => 'text-mint-500'],
            'received' => ['label' => 'Payment Received', 'sign' => '-', 'color' => 'text-mint-500'],
            'taken' => ['label' => 'Credit Taken', 'sign' => '-', 'color' => 'text-rose-500'],
            'paid' => ['label' => 'Payment Made', 'sign' => '+', 'color' => 'text-rose-500'],
        ];
    @endphp

    <script>
        function partyLedger(config) {
            return {
                showEntryModal: false,
                showDeletePartyConfirm: false,
                showEditPartyModal: false,
                submitting: false,
                entriesUrl: config.entriesUrl,
                partyUrl: config.partyUrl,
                defaultDate: config.defaultDate,
                entryForm: { type: 'given', amount: '', date: config.defaultDate, note: '' },
                editPartyForm: { name: config.partyName, phone: config.partyPhone, notes: config.partyNotes },
                typeLabels: {
                    given: 'They Owe More',
                    taken: 'You Owe More',
                    received: 'They Paid You',
                    paid: 'You Paid Them',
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
        partyName: {{ \Illuminate\Support\Js::from($party->name) }},
        partyPhone: {{ \Illuminate\Support\Js::from($party->phone) }},
        partyNotes: {{ \Illuminate\Support\Js::from($party->notes) }}
    })" x-on:keydown.escape.window="closeAll()" class="pb-4">

        <a href="{{ route('udhari.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-ink-500 dark:text-ink-400 hover:text-aurora-violet dark:hover:text-fuchsia-400 transition-colors mb-6">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
            </svg>
            All Parties
        </a>

        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 mb-8">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-ink-900 dark:text-white tracking-tight mb-1">{{ $party->name }}</h1>
                @if ($party->phone)
                    <p class="text-ink-500 dark:text-ink-400 font-medium">{{ $party->phone }}</p>
                @endif
                @if ($party->notes)
                    <p class="text-sm text-ink-400 dark:text-ink-500 mt-1">{{ $party->notes }}</p>
                @endif
            </div>
            <div class="flex items-center gap-2 flex-shrink-0">
                <button @click="openEditParty()"
                    class="p-2.5 rounded-xl text-ink-400 dark:text-ink-500 hover:text-aurora-violet hover:bg-aurora-gradient-soft transition-all"
                    title="Edit Party" aria-label="Edit Party">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                </button>
                <button @click="showDeletePartyConfirm = true"
                    class="p-2.5 rounded-xl text-ink-400 dark:text-ink-500 hover:text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-500/10 transition-all"
                    title="Delete Party" aria-label="Delete Party">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </button>
            </div>
        </div>

        <div class="relative overflow-hidden {{ $balance >= 0 ? 'bg-mint-500' : 'bg-rose-500' }} p-6 sm:p-8 rounded-3xl shadow-glow-violet text-white mb-8">
            <p class="text-white/80 text-xs font-semibold uppercase tracking-wider mb-1">{{ $balance == 0 ? 'Settled' : ($balance > 0 ? 'Owes You' : 'You Owe') }}</p>
            <h3 class="text-3xl sm:text-4xl font-bold">₹{{ number_format(abs($balance), 2) }}</h3>
        </div>

        <div class="grid grid-cols-2 gap-3 mb-8">
            <button @click="openAddEntry('given')"
                class="p-4 rounded-2xl border border-mint-500/30 bg-mint-50 dark:bg-mint-500/10 text-left hover:border-mint-500/60 transition-all">
                <p class="text-sm font-bold text-mint-600 dark:text-mint-400">They Owe More</p>
                <p class="text-xs text-ink-500 dark:text-ink-400 mt-0.5">Gave credit / lent money</p>
            </button>
            <button @click="openAddEntry('taken')"
                class="p-4 rounded-2xl border border-rose-500/30 bg-rose-50 dark:bg-rose-500/10 text-left hover:border-rose-500/60 transition-all">
                <p class="text-sm font-bold text-rose-600 dark:text-rose-400">You Owe More</p>
                <p class="text-xs text-ink-500 dark:text-ink-400 mt-0.5">Took credit / borrowed</p>
            </button>
            <button @click="openAddEntry('received')"
                class="p-4 rounded-2xl border border-ink-200 dark:border-ink-700 bg-white/70 dark:bg-ink-900/50 glass-panel text-left hover:border-mint-500/40 transition-all">
                <p class="text-sm font-bold text-ink-700 dark:text-ink-200">They Paid You</p>
                <p class="text-xs text-ink-500 dark:text-ink-400 mt-0.5">Reduces what they owe</p>
            </button>
            <button @click="openAddEntry('paid')"
                class="p-4 rounded-2xl border border-ink-200 dark:border-ink-700 bg-white/70 dark:bg-ink-900/50 glass-panel text-left hover:border-rose-500/40 transition-all">
                <p class="text-sm font-bold text-ink-700 dark:text-ink-200">You Paid Them</p>
                <p class="text-xs text-ink-500 dark:text-ink-400 mt-0.5">Reduces what you owe</p>
            </button>
        </div>

        <div class="bg-white/70 dark:bg-ink-900/50 glass-panel rounded-3xl border border-ink-200/70 dark:border-ink-800/70 shadow-glass overflow-hidden">
            <div class="px-6 py-5 border-b border-ink-200/70 dark:border-ink-800/70">
                <h2 class="text-lg font-bold text-ink-900 dark:text-white">History</h2>
            </div>

            @forelse ($ledger as $row)
                @php $meta = $typeMeta[$row['entry']->type]; @endphp
                <div class="px-6 py-4 flex items-center justify-between gap-4 border-b border-ink-100 dark:border-ink-800/50 last:border-b-0 group">
                    <div class="min-w-0">
                        <p class="font-semibold text-ink-900 dark:text-white text-sm">{{ $meta['label'] }}</p>
                        <p class="text-xs text-ink-500 dark:text-ink-400 mt-0.5">
                            {{ $row['entry']->date->format('d M Y') }}
                            @if ($row['entry']->note) &middot; {{ $row['entry']->note }} @endif
                        </p>
                    </div>
                    <div class="text-right flex items-center gap-2 flex-shrink-0">
                        <div>
                            <p class="font-bold {{ $meta['color'] }}">{{ $meta['sign'] }}₹{{ number_format($row['entry']->amount, 2) }}</p>
                            <p class="text-[11px] text-ink-400 dark:text-ink-500">Balance: ₹{{ number_format(abs($row['running_balance']), 2) }}</p>
                        </div>
                        <form action="{{ route('udhari.entries.destroy', $row['entry']->id) }}" method="POST"
                            onsubmit="return confirm('Remove this entry?')" class="opacity-0 group-hover:opacity-100 transition-opacity">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="p-2 rounded-lg text-ink-400 dark:text-ink-500 hover:text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-500/10 transition-all" title="Remove entry" aria-label="Remove entry">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="text-center py-16 px-6">
                    <p class="text-ink-500 dark:text-ink-400">No entries yet. Use the buttons above to record the first one.</p>
                </div>
            @endforelse
        </div>

        {{-- Add Entry modal --}}
        <div x-show="showEntryModal" style="display: none;" class="fixed inset-0 z-[60]">
            <div x-show="showEntryModal" x-transition.opacity @click="closeAll()" class="fixed inset-0 bg-ink-950/70 backdrop-blur-sm"></div>
            <div class="fixed inset-0 z-[60] overflow-y-auto flex items-end sm:items-center justify-center">
                <div class="w-full sm:p-4">
                    <div x-show="showEntryModal" x-transition:enter="transition ease-out duration-300"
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
                            <h3 class="text-lg sm:text-xl font-bold text-ink-900 dark:text-white" x-text="typeLabels[entryForm.type]"></h3>
                        </div>

                        <form method="POST" x-bind:action="entriesUrl" class="p-6 sm:p-8 space-y-5" @submit="submitting = true">
                            @csrf
                            <input type="hidden" name="type" x-model="entryForm.type">
                            <div>
                                <label class="block text-xs font-semibold text-ink-500 dark:text-ink-400 uppercase tracking-wider mb-2">Amount</label>
                                <div class="relative group">
                                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-ink-400 font-bold text-lg group-focus-within:text-aurora-violet transition-colors">₹</span>
                                    <input type="number" name="amount" x-model="entryForm.amount" required step="0.01" min="0.01" placeholder="0.00"
                                        class="w-full pl-10 pr-4 py-4 text-2xl font-bold rounded-2xl bg-ink-50 dark:bg-ink-800/60 border border-ink-200 dark:border-ink-700 text-ink-900 dark:text-white focus:border-aurora-violet focus:ring-0 transition-all">
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-ink-500 dark:text-ink-400 uppercase tracking-wider mb-2">Date</label>
                                <input type="date" name="date" x-model="entryForm.date" required
                                    class="w-full px-4 py-3 font-medium rounded-xl bg-ink-50 dark:bg-ink-800/60 border border-ink-200 dark:border-ink-700 text-ink-900 dark:text-white focus:border-aurora-violet focus:ring-0 transition-all">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-ink-500 dark:text-ink-400 uppercase tracking-wider mb-2">Note (optional)</label>
                                <input type="text" name="note" x-model="entryForm.note" placeholder="e.g. For groceries"
                                    class="w-full px-4 py-3 font-medium rounded-xl bg-ink-50 dark:bg-ink-800/60 border border-ink-200 dark:border-ink-700 text-ink-900 dark:text-white focus:border-aurora-violet focus:ring-0 transition-all">
                            </div>
                            <div class="pt-2 safe-bottom">
                                <button type="submit" :disabled="submitting"
                                    :class="submitting ? 'opacity-70 cursor-not-allowed' : 'hover:brightness-110 active:scale-[0.98]'"
                                    class="w-full py-4 rounded-xl font-semibold text-white bg-aurora-gradient shadow-glow-violet transition-all transform">
                                    Save Entry
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        {{-- Edit Party modal --}}
        <div x-show="showEditPartyModal" style="display: none;" class="fixed inset-0 z-[60]">
            <div x-show="showEditPartyModal" x-transition.opacity @click="closeAll()" class="fixed inset-0 bg-ink-950/70 backdrop-blur-sm"></div>
            <div class="fixed inset-0 z-[60] overflow-y-auto flex items-end sm:items-center justify-center">
                <div class="w-full sm:p-4">
                    <div x-show="showEditPartyModal" x-transition:enter="transition ease-out duration-300"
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
                            <h3 class="text-lg sm:text-xl font-bold text-ink-900 dark:text-white">Edit Party</h3>
                        </div>
                        <form method="POST" x-bind:action="partyUrl" class="p-6 sm:p-8 space-y-5" @submit="submitting = true">
                            @csrf
                            @method('PUT')
                            <div>
                                <label class="block text-xs font-semibold text-ink-500 dark:text-ink-400 uppercase tracking-wider mb-2">Name</label>
                                <input type="text" name="name" x-model="editPartyForm.name" required
                                    class="w-full px-4 py-3 font-medium rounded-xl bg-ink-50 dark:bg-ink-800/60 border border-ink-200 dark:border-ink-700 text-ink-900 dark:text-white focus:border-aurora-violet focus:ring-0 transition-all">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-ink-500 dark:text-ink-400 uppercase tracking-wider mb-2">Phone (optional)</label>
                                <input type="text" name="phone" x-model="editPartyForm.phone"
                                    class="w-full px-4 py-3 font-medium rounded-xl bg-ink-50 dark:bg-ink-800/60 border border-ink-200 dark:border-ink-700 text-ink-900 dark:text-white focus:border-aurora-violet focus:ring-0 transition-all">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-ink-500 dark:text-ink-400 uppercase tracking-wider mb-2">Notes (optional)</label>
                                <input type="text" name="notes" x-model="editPartyForm.notes"
                                    class="w-full px-4 py-3 font-medium rounded-xl bg-ink-50 dark:bg-ink-800/60 border border-ink-200 dark:border-ink-700 text-ink-900 dark:text-white focus:border-aurora-violet focus:ring-0 transition-all">
                            </div>
                            <div class="pt-2 safe-bottom">
                                <button type="submit" :disabled="submitting"
                                    :class="submitting ? 'opacity-70 cursor-not-allowed' : 'hover:brightness-110 active:scale-[0.98]'"
                                    class="w-full py-4 rounded-xl font-semibold text-white bg-aurora-gradient shadow-glow-violet transition-all transform">
                                    Update Party
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        {{-- Delete party confirmation --}}
        <div x-show="showDeletePartyConfirm" style="display: none;" class="fixed inset-0 z-[60]">
            <div x-show="showDeletePartyConfirm" x-transition.opacity @click="closeAll()" class="fixed inset-0 bg-ink-950/70 backdrop-blur-sm"></div>
            <div class="fixed inset-0 z-[60] overflow-y-auto flex items-center justify-center p-4">
                <div x-show="showDeletePartyConfirm" x-transition
                    class="w-full max-w-sm bg-white/90 dark:bg-ink-850/90 glass-panel rounded-3xl shadow-glass border border-ink-200/70 dark:border-ink-700/70 overflow-hidden p-6 sm:p-8">
                    <h3 class="text-lg font-bold text-ink-900 dark:text-white mb-2">Delete {{ $party->name }}?</h3>
                    <p class="text-sm text-ink-500 dark:text-ink-400 mb-6">This will permanently remove this party and their entire ledger history. This can't be undone.</p>
                    <div class="flex gap-3">
                        <button type="button" @click="closeAll()"
                            class="flex-1 py-3 rounded-xl font-semibold text-sm text-ink-700 dark:text-ink-200 bg-ink-100 dark:bg-ink-800 hover:bg-ink-200 dark:hover:bg-ink-700 transition-all">
                            Cancel
                        </button>
                        <form method="POST" action="{{ route('udhari.parties.destroy', $party->id) }}" class="flex-1">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-full py-3 rounded-xl font-semibold text-sm text-white bg-rose-500 hover:bg-rose-600 shadow-lg shadow-rose-500/25 transition-all">
                                Delete
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
