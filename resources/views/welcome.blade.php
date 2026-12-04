<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth" x-data="themeHandler()">

<head>
    @php $pageTitle = 'Smart books for your shop'; @endphp
    @include('layouts.partials.head')
    <meta name="description" content="DukanIQ helps shopkeepers track sales, expenses, stock and udhari from their phone — and export clean Excel reports.">
</head>

<body class="overflow-x-hidden font-sans antialiased">
    <header class="pt-safe sticky top-0 z-50 border-b border-line bg-canvas/80 backdrop-blur-xl">
        <div class="mx-auto flex h-14 max-w-6xl items-center justify-between gap-3 px-4 sm:px-6">
            <a href="/" aria-label="DukanIQ home"><x-logo /></a>
            <nav class="hidden items-center gap-7 text-sm text-fg-2 md:flex" aria-label="Sections">
                <a href="#features" class="transition-colors hover:text-fg">Features</a>
                <a href="#how" class="transition-colors hover:text-fg">How it works</a>
            </nav>
            <div class="flex items-center gap-1.5">
                <button type="button" @click="toggleTheme()" class="btn btn-tertiary btn-icon" aria-label="Toggle dark mode">
                    <x-icon name="moon" class="h-[1.1rem] w-[1.1rem]" x-show="!isDark" />
                    <x-icon name="sun" class="h-[1.1rem] w-[1.1rem]" x-show="isDark" x-cloak />
                </button>
                @auth
                    <a href="{{ url('/dashboard') }}" class="btn btn-primary">Open app</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-tertiary">Log in</a>
                    <a href="{{ route('register') }}" class="btn btn-primary">Get started</a>
                @endauth
            </div>
        </div>
    </header>

    {{-- Hero --}}
    <section class="relative overflow-hidden border-b border-line">
        <div class="pointer-events-none absolute inset-0 opacity-70" aria-hidden="true"
            style="background-image: linear-gradient(rgb(var(--line)) 1px, transparent 1px), linear-gradient(90deg, rgb(var(--line)) 1px, transparent 1px); background-size: 40px 40px; mask-image: radial-gradient(ellipse at 50% 0%, black 15%, transparent 65%);"></div>

        <div class="relative mx-auto max-w-6xl px-4 pb-16 pt-16 text-center sm:px-6 sm:pt-24 lg:pb-24">
            <span class="badge badge-brand mx-auto h-6 px-2.5 text-xs"><x-icon name="sparkles" class="h-3.5 w-3.5" /> Bookkeeping for everyday shops</span>
            <h1 class="mx-auto mt-6 max-w-3xl text-[2.5rem] font-semibold leading-[1.08] tracking-[-0.035em] text-fg sm:text-6xl">
                Run your shop's books<br class="hidden sm:block"> without the notebook.
            </h1>
            <p class="mx-auto mt-5 max-w-xl text-base leading-relaxed text-fg-2 sm:text-lg">
                Record sales and expenses in seconds, keep stock in check, and always know who owes what — from any phone.
            </p>
            <div class="mt-8 flex flex-col justify-center gap-2.5 sm:flex-row">
                @auth
                    <a href="{{ url('/dashboard') }}" class="btn btn-primary btn-lg">Open your dashboard <x-icon name="arrow-right" class="h-4 w-4" /></a>
                @else
                    <a href="{{ route('register') }}" class="btn btn-primary btn-lg">Start free <x-icon name="arrow-right" class="h-4 w-4" /></a>
                    <a href="{{ route('login') }}" class="btn btn-secondary btn-lg">Log in</a>
                @endauth
            </div>
            <p class="mt-4 text-xs text-fg-3">No credit card · Works in any browser</p>

            {{-- Product preview --}}
            <div class="mx-auto mt-14 max-w-4xl text-left" aria-hidden="true">
                <div class="rounded-2xl border border-line bg-surface-2 p-2 shadow-pop">
                    <div class="overflow-hidden rounded-xl border border-line bg-canvas">
                        <div class="flex items-center gap-1.5 border-b border-line bg-surface px-4 py-2.5">
                            <span class="h-2.5 w-2.5 rounded-full bg-line-strong"></span><span class="h-2.5 w-2.5 rounded-full bg-line-strong"></span><span class="h-2.5 w-2.5 rounded-full bg-line-strong"></span>
                            <span class="ml-3 text-xs text-fg-3">Overview · This month</span>
                        </div>
                        <div class="grid grid-cols-2 gap-3 p-4 md:grid-cols-4">
                            @foreach ([['Net profit', '₹48,250', ''], ['Sales', '₹1,24,600', ''], ['Expenses', '₹76,350', ''], ['Profit margin', '38.7%', '']] as [$l, $v])
                                <div class="card card-body !p-4">
                                    <p class="text-xs font-medium text-fg-2">{{ $l }}</p>
                                    <p class="num mt-2 text-xl font-semibold tracking-tight text-fg">{{ $v }}</p>
                                </div>
                            @endforeach
                        </div>
                        <div class="mx-4 mb-4 overflow-hidden rounded-xl border border-line bg-surface">
                            <table class="table">
                                <thead><tr><th>Date</th><th>Description</th><th class="hidden sm:table-cell">Category</th><th class="text-right">Amount</th></tr></thead>
                                <tbody>
                                    @foreach ([['Today', 'Counter sale', 'Sales', '+₹1,450', true], ['Today', 'Electricity bill', 'Utilities', '−₹2,180', false], ['Yesterday', 'Rice 5kg × 4', 'Sales', '+₹1,560', true]] as [$dt, $d, $c, $a, $in])
                                        <tr>
                                            <td class="text-fg-2">{{ $dt }}</td>
                                            <td><span class="flex items-center gap-2.5"><span class="icon-tile {{ $in ? 'icon-tile-pos' : 'icon-tile-neg' }} h-6 w-6 rounded-md"><x-icon :name="$in ? 'arrow-in' : 'arrow-out'" class="h-3 w-3" stroke="2" /></span><span class="font-medium text-fg">{{ $d }}</span></span></td>
                                            <td class="hidden sm:table-cell"><span class="badge badge-neutral">{{ $c }}</span></td>
                                            <td class="col-num font-medium {{ $in ? 'text-pos' : 'text-fg' }}">{{ $a }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Features --}}
    <section id="features" class="scroll-mt-16 py-20 sm:py-24">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="mb-12 max-w-2xl">
                <p class="overline mb-3 text-brand-fg">Everything in one place</p>
                <h2 class="text-3xl font-semibold tracking-[-0.03em] text-fg sm:text-4xl">Clear numbers, without the accounting jargon.</h2>
            </div>
            <div class="grid gap-px overflow-hidden rounded-xl border border-line bg-line sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['trending-up', 'pos', 'Sales & expenses', 'Add an entry in seconds and see profit for today, this month or any range.'],
                    ['box', 'brand', 'Live stock', 'Link a sale to a product and stock updates itself, with low-stock alerts.'],
                    ['exchange', 'warn', 'Udhari ledger', 'Credit given and taken for every customer and supplier, with running balances.'],
                    ['chart', 'neutral', 'Reports & exports', 'Monthly trends, a P&L statement and clean Excel workbooks for your accountant.'],
                ] as [$icon, $tone, $title, $body])
                    <div class="bg-surface p-6">
                        <span class="icon-tile icon-tile-{{ $tone }} mb-5"><x-icon :name="$icon" class="h-4 w-4" /></span>
                        <h3 class="text-sm font-semibold text-fg">{{ $title }}</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-fg-2">{{ $body }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- How it works --}}
    <section id="how" class="scroll-mt-16 border-t border-line bg-surface-2 py-20 sm:py-24">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="mb-12 max-w-2xl">
                <p class="overline mb-3 text-brand-fg">How it works</p>
                <h2 class="text-3xl font-semibold tracking-[-0.03em] text-fg sm:text-4xl">Up and running before your next customer.</h2>
            </div>
            <ol class="grid gap-4 md:grid-cols-3">
                @foreach ([
                    ['Create your account', 'Sign up with your email and verify with a one-time code.'],
                    ['Add your products', 'Enter what you sell with cost, price and opening stock — or skip it for now.'],
                    ['Record as you go', 'Tap “New entry” for every sale or expense. DukanIQ does the maths.'],
                ] as $i => [$title, $body])
                    <li class="card card-body">
                        <span class="num flex h-7 w-7 items-center justify-center rounded-full border border-line-strong text-xs font-semibold text-fg">{{ $i + 1 }}</span>
                        <h3 class="mt-4 text-sm font-semibold text-fg">{{ $title }}</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-fg-2">{{ $body }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    <section class="border-t border-line py-20 text-center sm:py-24">
        <div class="mx-auto max-w-2xl px-4">
            <h2 class="text-3xl font-semibold tracking-[-0.03em] text-fg sm:text-4xl">Ready to close the notebook?</h2>
            <p class="mt-3 text-fg-2">Setup takes under two minutes.</p>
            <a href="{{ auth()->check() ? url('/dashboard') : route('register') }}" class="btn btn-primary btn-lg mt-8">
                {{ auth()->check() ? 'Open your dashboard' : 'Get started free' }} <x-icon name="arrow-right" class="h-4 w-4" />
            </a>
        </div>
    </section>

    <footer class="pb-safe border-t border-line">
        <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-3 px-4 py-6 sm:flex-row sm:px-6">
            <x-logo size="sm" />
            <p class="text-xs text-fg-3">&copy; {{ date('Y') }} DukanIQ. All rights reserved.</p>
        </div>
    </footer>
</body>

</html>
