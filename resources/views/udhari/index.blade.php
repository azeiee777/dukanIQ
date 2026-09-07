<x-app-layout>
    @php $defaultDate = now()->format('Y-m-d'); @endphp

    <script>
        function udhariPage(config) {
            return {
                showPartyModal: false,
                submitting: false,
                partiesBaseUrl: config.partiesBaseUrl,
                partyForm: { name: '', phone: '', notes: '' },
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

    <div x-data="udhariPage({ partiesBaseUrl: {{ \Illuminate\Support\Js::from(url('/udhari/parties')) }} })"
        x-on:keydown.escape.window="closeAll()" class="pb-4">

        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-ink-900 dark:text-white tracking-tight mb-2">Udhari</h1>
                <p class="text-ink-500 dark:text-ink-400 font-medium">Who owes you, and who you owe.</p>
            </div>
            <button @click="openAddParty()"
                class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl font-semibold text-sm text-white bg-aurora-gradient hover:brightness-110 shadow-glow-violet transition-all duration-200 transform active:scale-[0.98]">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 5v14m7-7H5"></path>
                </svg>
                Add Party
            </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-6 mb-8">
            <div class="bg-white/70 dark:bg-ink-900/50 glass-panel p-6 rounded-3xl border border-ink-200/70 dark:border-ink-800/70 shadow-glass">
                <p class="text-ink-500 dark:text-ink-400 text-xs font-semibold uppercase tracking-wider mb-1">You're Owed</p>
                <h3 class="text-2xl sm:text-3xl font-bold text-mint-500">₹{{ number_format($totals['receivable'], 2) }}</h3>
            </div>
            <div class="bg-white/70 dark:bg-ink-900/50 glass-panel p-6 rounded-3xl border border-ink-200/70 dark:border-ink-800/70 shadow-glass">
                <p class="text-ink-500 dark:text-ink-400 text-xs font-semibold uppercase tracking-wider mb-1">You Owe</p>
                <h3 class="text-2xl sm:text-3xl font-bold text-rose-500">₹{{ number_format($totals['payable'], 2) }}</h3>
            </div>
            <div class="relative overflow-hidden bg-aurora-gradient p-6 rounded-3xl shadow-glow-violet text-white">
                <p class="text-white/80 text-xs font-semibold uppercase tracking-wider mb-1">Net Position</p>
                <h3 class="text-2xl sm:text-3xl font-bold">{{ $totals['net'] >= 0 ? '+' : '' }}₹{{ number_format($totals['net'], 2) }}</h3>
            </div>
        </div>

        <div class="bg-white/70 dark:bg-ink-900/50 glass-panel rounded-3xl border border-ink-200/70 dark:border-ink-800/70 shadow-glass overflow-hidden">
            <div class="px-6 py-5 border-b border-ink-200/70 dark:border-ink-800/70 flex items-center justify-between">
                <h2 class="text-lg font-bold text-ink-900 dark:text-white">Parties</h2>
                <span class="text-xs font-semibold bg-ink-100 dark:bg-ink-800 text-ink-500 dark:text-ink-400 px-2.5 py-1 rounded-lg">{{ $parties->count() }}</span>
            </div>

            @forelse ($parties as $party)
                @php $balance = $party->balance(); @endphp
                <div class="px-4 sm:px-6 py-4 flex items-center justify-between gap-3 border-b border-ink-100 dark:border-ink-800/50 last:border-b-0 hover:bg-ink-50/70 dark:hover:bg-ink-800/40 transition-colors">
                    <a href="{{ route('udhari.parties.show', $party->id) }}" class="min-w-0 flex-1 flex items-center gap-3 group">
                        <div class="w-10 h-10 rounded-xl bg-aurora-gradient-soft flex items-center justify-center flex-shrink-0 text-aurora-violet dark:text-fuchsia-400 font-bold text-sm">
                            {{ strtoupper(substr($party->name, 0, 1)) }}
                        </div>
                        <div class="min-w-0">
                            <p class="font-semibold text-ink-900 dark:text-white truncate group-hover:text-aurora-violet dark:group-hover:text-fuchsia-400 transition-colors">{{ $party->name }}</p>
                            <p class="text-xs {{ $balance > 0 ? 'text-mint-500' : ($balance < 0 ? 'text-rose-500' : 'text-ink-400') }} font-semibold mt-0.5">
                                {{ $balance == 0 ? 'Settled' : ($balance > 0 ? 'Owes you ₹' . number_format($balance, 2) : 'You owe ₹' . number_format(abs($balance), 2)) }}
                            </p>
                        </div>
                    </a>
                    <a href="{{ route('udhari.parties.show', $party->id) }}"
                        class="inline-flex items-center gap-1.5 px-3 sm:px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold text-white bg-aurora-gradient hover:brightness-110 shadow-glow-violet transition-all flex-shrink-0">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 5v14m7-7H5"></path>
                        </svg>
                        <span class="hidden sm:inline">Add Entry</span>
                    </a>
                </div>
            @empty
                <div class="text-center py-16 px-6">
                    <div class="w-16 h-16 bg-aurora-gradient-soft rounded-2xl flex items-center justify-center mx-auto mb-5">
                        <svg class="w-8 h-8 text-aurora-violet dark:text-fuchsia-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12l3 3 6-6M6 8l-3 3 5 5 2-2m8-6l3 3-5 5-2-2M9 11l2-2 4 4-2 2" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-ink-900 dark:text-white mb-2">No parties yet</h3>
                    <p class="text-ink-500 dark:text-ink-400 max-w-sm mx-auto mb-6">Add a customer or supplier to start tracking credit given or taken.</p>
                    <button @click="openAddParty()"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl font-semibold text-sm text-white bg-aurora-gradient hover:brightness-110 shadow-glow-violet transition-all">
                        Add Party
                    </button>
                </div>
            @endforelse
        </div>

        {{-- Add Party modal --}}
        <div x-show="showPartyModal" style="display: none;" class="fixed inset-0 z-[60]">
            <div x-show="showPartyModal" x-transition.opacity @click="closeAll()" class="fixed inset-0 bg-ink-950/70 backdrop-blur-sm"></div>
            <div class="fixed inset-0 z-[60] overflow-y-auto flex items-end sm:items-center justify-center">
                <div class="w-full sm:p-4">
                    <div x-show="showPartyModal" x-transition:enter="transition ease-out duration-300"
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
                            <h3 class="text-lg sm:text-xl font-bold text-ink-900 dark:text-white">Add Party</h3>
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

                        <form method="POST" action="{{ route('udhari.parties.store') }}" class="p-6 sm:p-8 space-y-5" @submit="submitting = true">
                            @csrf
                            <div>
                                <label class="block text-xs font-semibold text-ink-500 dark:text-ink-400 uppercase tracking-wider mb-2">Name</label>
                                <input type="text" name="name" x-model="partyForm.name" required placeholder="e.g. Ramesh Kirana"
                                    class="w-full px-4 py-3 font-medium rounded-xl bg-ink-50 dark:bg-ink-800/60 border border-ink-200 dark:border-ink-700 text-ink-900 dark:text-white focus:border-aurora-violet focus:ring-0 transition-all">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-ink-500 dark:text-ink-400 uppercase tracking-wider mb-2">Phone (optional)</label>
                                <input type="text" name="phone" x-model="partyForm.phone" placeholder="9999999999"
                                    class="w-full px-4 py-3 font-medium rounded-xl bg-ink-50 dark:bg-ink-800/60 border border-ink-200 dark:border-ink-700 text-ink-900 dark:text-white focus:border-aurora-violet focus:ring-0 transition-all">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-ink-500 dark:text-ink-400 uppercase tracking-wider mb-2">Notes (optional)</label>
                                <input type="text" name="notes" x-model="partyForm.notes" placeholder="e.g. Regular customer"
                                    class="w-full px-4 py-3 font-medium rounded-xl bg-ink-50 dark:bg-ink-800/60 border border-ink-200 dark:border-ink-700 text-ink-900 dark:text-white focus:border-aurora-violet focus:ring-0 transition-all">
                            </div>
                            <div class="pt-2 safe-bottom">
                                <button type="submit" :disabled="submitting"
                                    :class="submitting ? 'opacity-70 cursor-not-allowed' : 'hover:brightness-110 active:scale-[0.98]'"
                                    class="w-full py-4 rounded-xl font-semibold text-white bg-aurora-gradient shadow-glow-violet transition-all transform">
                                    Add Party
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
