<x-app-layout>
    @php $net = (float) $totals['net']; @endphp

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
    })" x-on:keydown.escape.window="closeAll()" class="animate-fade-up">

        <x-page-header title="Udhari" subtitle="Who owes you, and who you owe.">
            <x-slot:actions>
                <a href="{{ route('udhari.export') }}" class="btn btn-secondary">
                    <x-icon name="download" class="h-4 w-4" /> Export
                </a>
                <button type="button" @click="openAddParty()" class="btn btn-primary">
                    <x-icon name="plus" class="h-4 w-4" stroke="2.4" /> Add party
                </button>
            </x-slot:actions>
        </x-page-header>

        <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
            <section class="hero-card col-span-2" aria-label="Net position">
                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-white/60">Net position</p>
                <p class="amount mt-3 text-4xl leading-none sm:text-[2.75rem] {{ $net < 0 ? 'text-rose-300' : 'text-white' }}">
                    <x-money :value="$net" :decimals="2" :sign="true" />
                </p>
                <p class="mt-4 text-xs text-white/50">
                    {{ $net > 0 ? 'Overall, customers owe you more than you owe.' : ($net < 0 ? 'Overall, you owe more than you are owed.' : 'Everything is settled.') }}
                </p>
            </section>

            <div class="card card-pad flex flex-col justify-between">
                <span class="tile tile-success h-9 w-9 rounded-xl"><x-icon name="arrow-in" class="h-4 w-4" stroke="2.2" /></span>
                <div class="mt-4">
                    <p class="eyebrow">You'll get</p>
                    <p class="amount mt-1 text-xl text-mint-600 dark:text-mint-400 sm:text-2xl"><x-money :value="$totals['receivable']" /></p>
                </div>
            </div>

            <div class="card card-pad flex flex-col justify-between">
                <span class="tile tile-danger h-9 w-9 rounded-xl"><x-icon name="arrow-out" class="h-4 w-4" stroke="2.2" /></span>
                <div class="mt-4">
                    <p class="eyebrow">You'll give</p>
                    <p class="amount mt-1 text-xl text-rose-600 dark:text-rose-400 sm:text-2xl"><x-money :value="$totals['payable']" /></p>
                </div>
            </div>
        </div>

        <section class="mt-8" aria-labelledby="parties-heading">
            <div class="mb-3 flex items-center justify-between gap-3">
                <h2 id="parties-heading" class="flex items-center gap-2 text-lg font-bold tracking-tight text-ink-900 dark:text-white">
                    Parties <span class="badge badge-neutral tabular-nums">{{ $parties->count() }}</span>
                </h2>
                <a href="{{ route('udhari.export') }}" class="btn btn-ghost btn-sm sm:hidden"><x-icon name="download" class="h-4 w-4" /> Export</a>
            </div>

            @if ($parties->count())
                <div class="relative mb-3">
                    <x-icon name="search" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
                    <input type="search" x-model="query" placeholder="Search by name or phone" class="input input-icon" aria-label="Search parties">
                </div>
                <div class="-mx-4 mb-4 overflow-x-auto px-4 no-scrollbar sm:mx-0 sm:px-0">
                    <div class="flex gap-2">
                        @foreach (['all' => 'All', 'get' => "You'll get", 'give' => "You'll give", 'settled' => 'Settled'] as $key => $label)
                            <button type="button" @click="filter = '{{ $key }}'" :class="filter === '{{ $key }}' ? 'chip-active' : ''" class="chip">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="card list overflow-hidden">
                @forelse ($parties as $party)
                    @php
                        $balance = (float) $party->balance();
                        $side = $balance > 0 ? 'get' : ($balance < 0 ? 'give' : 'settled');
                        $initials = collect(preg_split('/\s+/', trim($party->name)))->filter()->take(2)
                            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
                    @endphp
                    <a href="{{ route('udhari.parties.show', $party->id) }}" class="list-row list-row-interactive"
                        x-show="matches({{ \Illuminate\Support\Js::from($party->name) }}, {{ \Illuminate\Support\Js::from((string) $party->phone) }}, '{{ $side }}')">
                        <span class="tile {{ $side === 'get' ? 'tile-success' : ($side === 'give' ? 'tile-danger' : 'tile-neutral') }} rounded-full">{{ $initials }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-semibold text-ink-900 dark:text-white">{{ $party->name }}</span>
                            <span class="mt-0.5 block truncate text-xs text-ink-500 dark:text-ink-400">{{ $party->phone ?: ($party->notes ?: 'No phone added') }}</span>
                        </span>
                        <span class="text-right">
                            @if ($side === 'settled')
                                <span class="badge badge-neutral"><x-icon name="check" class="h-3 w-3" stroke="2.6" /> Settled</span>
                            @else
                                <span class="amount block text-[0.95rem] {{ $side === 'get' ? 'text-mint-600 dark:text-mint-400' : 'text-rose-600 dark:text-rose-400' }}">
                                    <x-money :value="abs($balance)" :decimals="fmod(abs($balance), 1) ? 2 : 0" />
                                </span>
                                <span class="text-2xs font-semibold uppercase tracking-wide text-ink-400">{{ $side === 'get' ? "You'll get" : "You'll give" }}</span>
                            @endif
                        </span>
                        <x-icon name="chevron-right" class="h-4 w-4 text-ink-300 dark:text-ink-600" />
                    </a>
                @empty
                    <div class="flex flex-col items-center px-6 py-14 text-center">
                        <span class="tile tile-brand mb-4 h-14 w-14 rounded-2xl"><x-icon name="users" class="h-6 w-6" /></span>
                        <h3 class="text-base font-bold text-ink-900 dark:text-white">No parties yet</h3>
                        <p class="mt-1 max-w-xs text-sm text-ink-500 dark:text-ink-400">Add a customer or supplier to start tracking credit given or taken.</p>
                        <button type="button" @click="openAddParty()" class="btn btn-primary mt-5">
                            <x-icon name="plus" class="h-4 w-4" stroke="2.4" /> Add party
                        </button>
                    </div>
                @endforelse
            </div>
        </section>

        <button type="button" @click="openAddParty()" x-show="!showPartyModal" class="fab" aria-label="Add party">
            <x-icon name="plus" class="h-5 w-5" stroke="2.6" /> Party
        </button>

        <x-sheet show="showPartyModal" title="Add party" subtitle="A customer or supplier you give or take credit from.">
            @if ($errors->any())
                <div class="alert alert-error mb-5">
                    <x-icon name="alert-circle" class="mt-0.5 h-4 w-4" />
                    <ul class="space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('udhari.parties.store') }}" class="space-y-5" @submit="submitting = true">
                @csrf
                <div>
                    <label for="party-name" class="label">Name</label>
                    <input id="party-name" type="text" name="name" x-model="partyForm.name" required placeholder="e.g. Ramesh Kirana" class="input" autocomplete="off">
                </div>
                <div>
                    <label for="party-phone" class="label">Phone <span class="font-normal text-ink-400">(optional)</span></label>
                    <div class="relative">
                        <x-icon name="phone" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
                        <input id="party-phone" type="tel" name="phone" x-model="partyForm.phone" inputmode="tel" placeholder="98765 43210" class="input input-icon" autocomplete="off">
                    </div>
                </div>
                <div>
                    <label for="party-notes" class="label">Notes <span class="font-normal text-ink-400">(optional)</span></label>
                    <input id="party-notes" type="text" name="notes" x-model="partyForm.notes" placeholder="e.g. Regular customer" class="input">
                </div>
                <button type="submit" :disabled="submitting" class="btn btn-primary btn-lg btn-block">
                    <span x-text="submitting ? 'Saving…' : 'Add party'">Add party</span>
                </button>
            </form>
        </x-sheet>
    </div>
</x-app-layout>
