<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth" x-data="themeHandler()">

<head>
    @php $pageTitle = 'Smart books for your shop'; @endphp
    @include('layouts.partials.head')
    <meta name="description" content="DukanIQ helps shopkeepers track sales, expenses, stock and udhari from their phone — and export clean Excel reports.">
</head>

<body class="overflow-x-hidden font-sans antialiased">
    {{-- Nav --}}
    <header class="pt-safe sticky top-0 z-50 border-b border-ink-200/60 bg-ink-50/80 backdrop-blur-xl dark:border-white/[0.06] dark:bg-ink-950/75">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-3 px-4 sm:px-6">
            <a href="/" aria-label="DukanIQ home"><x-logo size="sm" /></a>

            <nav class="hidden items-center gap-8 text-sm font-semibold text-ink-500 dark:text-ink-400 md:flex" aria-label="Sections">
                <a href="#features" class="hover:text-ink-900 dark:hover:text-white">Features</a>
                <a href="#how" class="hover:text-ink-900 dark:hover:text-white">How it works</a>
            </nav>

            <div class="flex items-center gap-1 sm:gap-2">
                <button type="button" @click="toggleTheme()" class="icon-btn" aria-label="Toggle dark mode">
                    <x-icon name="moon" x-show="!isDark" />
                    <x-icon name="sun" x-show="isDark" x-cloak />
                </button>
                @auth
                    <a href="{{ url('/dashboard') }}" class="btn btn-dark btn-sm min-h-[40px] px-4">Open app</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-ghost btn-sm min-h-[40px] px-3">Log in</a>
                    <a href="{{ route('register') }}" class="btn btn-dark btn-sm min-h-[40px] px-4">Get started</a>
                @endauth
            </div>
        </div>
    </header>

    {{-- Hero --}}
    <section class="relative overflow-hidden">
        <div class="pointer-events-none absolute inset-0 -z-10" aria-hidden="true">
            <div class="absolute -top-40 left-1/2 h-[36rem] w-[36rem] -translate-x-1/2 rounded-full bg-brand-400/20 blur-[120px] dark:bg-brand-500/20"></div>
            <div class="absolute bottom-0 right-0 h-80 w-80 rounded-full bg-mint-400/10 blur-[100px]"></div>
        </div>

        <div class="mx-auto grid max-w-6xl items-center gap-12 px-4 pb-16 pt-12 sm:px-6 sm:pt-20 lg:grid-cols-2 lg:gap-16 lg:pb-28 lg:pt-24">
            <div class="text-center lg:text-left">
                <span class="badge badge-brand mb-6 px-3 py-1 text-xs">
                    <x-icon name="sparkles" class="h-3.5 w-3.5" /> Built for everyday shopkeepers
                </span>
                <h1 class="text-[2.6rem] font-extrabold leading-[1.05] tracking-tight text-ink-900 dark:text-white sm:text-6xl">
                    Your shop's books,<br>
                    <span class="bg-gradient-to-r from-brand-600 to-brand-400 bg-clip-text text-transparent dark:from-brand-300 dark:to-brand-500">in your pocket.</span>
                </h1>
                <p class="mx-auto mt-6 max-w-xl text-lg leading-relaxed text-ink-500 dark:text-ink-400 lg:mx-0">
                    Swap the notebook for something smarter. Record sales and expenses in seconds, keep stock in check, and never lose track of udhari.
                </p>
                <div class="mt-9 flex flex-col gap-3 sm:flex-row sm:justify-center lg:justify-start">
                    @auth
                        <a href="{{ url('/dashboard') }}" class="btn btn-primary btn-lg">Open your dashboard <x-icon name="arrow-right" class="h-4 w-4" /></a>
                    @else
                        <a href="{{ route('register') }}" class="btn btn-primary btn-lg">Start free <x-icon name="arrow-right" class="h-4 w-4" /></a>
                        <a href="{{ route('login') }}" class="btn btn-secondary btn-lg">I already have an account</a>
                    @endauth
                </div>
                <p class="mt-5 text-sm text-ink-400">No credit card. Works on any phone browser.</p>
            </div>

            {{-- Product preview: a phone rendered in HTML, using the real design system. --}}
            <div class="relative mx-auto w-full max-w-[21rem]" aria-hidden="true">
                <div class="rounded-[2.75rem] bg-ink-900 p-2.5 shadow-pop ring-1 ring-ink-900/10 dark:bg-ink-800 dark:ring-white/10">
                    <div class="overflow-hidden rounded-[2.25rem] bg-ink-50 dark:bg-ink-950">
                        <div class="flex items-center justify-between px-5 pb-2 pt-4">
                            <x-logo size="sm" />
                            <span class="h-8 w-8 rounded-full bg-brand-100 dark:bg-brand-500/20"></span>
                        </div>
                        <div class="space-y-3 px-4 pb-5">
                            <p class="pt-1 text-xl font-extrabold tracking-tight text-ink-900 dark:text-white">Overview</p>
                            <div class="hero-card !p-4">
                                <p class="text-2xs font-semibold uppercase tracking-[0.14em] text-white/60">Net profit · Today</p>
                                <p class="amount mt-2 text-3xl">+₹12,450</p>
                                <div class="mt-4 grid grid-cols-2 gap-2">
                                    <div class="rounded-xl bg-white/[0.06] p-2.5 ring-1 ring-inset ring-white/10">
                                        <p class="text-2xs text-white/60">Sales</p>
                                        <p class="amount text-sm">₹18,200</p>
                                    </div>
                                    <div class="rounded-xl bg-white/[0.06] p-2.5 ring-1 ring-inset ring-white/10">
                                        <p class="text-2xs text-white/60">Expenses</p>
                                        <p class="amount text-sm">₹5,750</p>
                                    </div>
                                </div>
                            </div>
                            <div class="card list overflow-hidden !rounded-2xl">
                                @foreach ([['Counter sale', 'Sales', '+₹450', true], ['Electricity bill', 'Utilities', '−₹1,200', false], ['Rice 5kg × 3', 'Sales', '+₹1,050', true]] as [$d, $c, $a, $in])
                                    <div class="flex items-center gap-2.5 px-3 py-2.5">
                                        <span class="tile {{ $in ? 'tile-success' : 'tile-danger' }} h-8 w-8 rounded-xl"><x-icon :name="$in ? 'arrow-in' : 'arrow-out'" class="h-3.5 w-3.5" stroke="2.4" /></span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-xs font-semibold text-ink-900 dark:text-white">{{ $d }}</span>
                                            <span class="block text-2xs text-ink-500">{{ $c }}</span>
                                        </span>
                                        <span class="amount text-xs {{ $in ? 'text-mint-600 dark:text-mint-400' : 'text-ink-900 dark:text-white' }}">{{ $a }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
                <div class="absolute -left-8 top-[58%] hidden rounded-2xl bg-white p-3 shadow-pop ring-1 ring-ink-200/70 dark:bg-ink-900 dark:ring-white/10 sm:block">
                    <div class="flex items-center gap-2.5">
                        <span class="tile tile-warning h-8 w-8 rounded-xl"><x-icon name="warning" class="h-4 w-4" /></span>
                        <span><span class="block text-2xs font-semibold text-ink-500">Low stock</span><span class="block text-xs font-bold text-ink-900 dark:text-white">Sugar 1kg · 3 left</span></span>
                    </div>
                </div>
                <div class="absolute -right-6 bottom-16 hidden rounded-2xl bg-white p-3 shadow-pop ring-1 ring-ink-200/70 dark:bg-ink-900 dark:ring-white/10 sm:block">
                    <div class="flex items-center gap-2.5">
                        <span class="tile tile-success h-8 w-8 rounded-full text-2xs">RK</span>
                        <span><span class="block text-2xs font-semibold text-ink-500">You'll get</span><span class="amount block text-xs text-mint-600 dark:text-mint-400">₹2,300</span></span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Features --}}
    <section id="features" class="scroll-mt-20 border-y border-ink-200/60 bg-white py-20 dark:border-white/[0.06] dark:bg-ink-900/40 sm:py-24">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="mx-auto mb-12 max-w-2xl text-center sm:mb-16">
                <p class="eyebrow mb-3 text-brand-600 dark:text-brand-400">Everything in one place</p>
                <h2 class="text-3xl font-extrabold tracking-tight text-ink-900 dark:text-white sm:text-4xl">Clear numbers, without the accounting jargon.</h2>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['trending-up', 'success', 'Sales & expenses', 'Add an entry in seconds and see profit for today, this month or any range.'],
                    ['box', 'brand', 'Live stock', 'Link a sale to a product and stock updates itself. Get low-stock alerts.'],
                    ['exchange', 'warning', 'Udhari ledger', 'Track credit given and taken for every customer and supplier, with running balances.'],
                    ['table', 'neutral', 'Excel reports', 'Download a clean, branded workbook to share with your accountant.'],
                ] as [$icon, $tone, $title, $body])
                    <div class="card card-pad">
                        <span class="tile tile-{{ $tone }} mb-5 h-11 w-11 rounded-2xl"><x-icon :name="$icon" /></span>
                        <h3 class="text-base font-bold text-ink-900 dark:text-white">{{ $title }}</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-ink-500 dark:text-ink-400">{{ $body }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- How it works --}}
    <section id="how" class="scroll-mt-20 py-20 sm:py-24">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="mx-auto mb-12 max-w-2xl text-center">
                <p class="eyebrow mb-3 text-brand-600 dark:text-brand-400">How it works</p>
                <h2 class="text-3xl font-extrabold tracking-tight text-ink-900 dark:text-white sm:text-4xl">Up and running before your next customer.</h2>
            </div>
            <ol class="grid gap-4 md:grid-cols-3">
                @foreach ([
                    ['Create your account', 'Sign up with your email and verify with a one-time code.'],
                    ['Add your products', 'Enter what you sell with cost, price and opening stock — or skip it.'],
                    ['Record as you go', 'Tap + for every sale or expense. DukanIQ does the maths.'],
                ] as $i => [$title, $body])
                    <li class="card card-pad">
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-ink-900 text-sm font-bold text-white dark:bg-white dark:text-ink-900">{{ $i + 1 }}</span>
                        <h3 class="mt-5 text-base font-bold text-ink-900 dark:text-white">{{ $title }}</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-ink-500 dark:text-ink-400">{{ $body }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- CTA --}}
    <section class="px-4 pb-20 sm:px-6 sm:pb-24">
        <div class="hero-card mx-auto max-w-6xl !p-8 text-center sm:!p-14">
            <h2 class="text-3xl font-extrabold tracking-tight sm:text-4xl">Ready to close the notebook?</h2>
            <p class="mx-auto mt-4 max-w-lg text-white/60">Setup takes under two minutes. No credit card required.</p>
            <a href="{{ auth()->check() ? url('/dashboard') : route('register') }}" class="btn btn-lg mt-8 bg-white px-8 text-ink-900 hover:bg-ink-100">
                {{ auth()->check() ? 'Open your dashboard' : 'Get started free' }} <x-icon name="arrow-right" class="h-4 w-4" />
            </a>
        </div>
    </section>

    <footer class="pb-safe border-t border-ink-200/60 dark:border-white/[0.06]">
        <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-4 px-4 py-8 sm:flex-row sm:px-6">
            <x-logo size="sm" />
            <p class="text-sm text-ink-400">&copy; {{ date('Y') }} DukanIQ. All rights reserved.</p>
        </div>
    </footer>
</body>

</html>
