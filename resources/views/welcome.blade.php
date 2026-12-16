<!DOCTYPE html>
<html lang="en-IN" class="scroll-smooth" x-data="themeHandler()">

@php
    $pageTitle = 'Sales, stock and udhari for your shop';
    $start = auth()->check() ? url('/dashboard') : route('register');
    $startLabel = auth()->check() ? 'Open your shop' : 'Start free';
@endphp

<head>
    @include('layouts.partials.head')
    <meta name="description" content="DukanIQ keeps your shop's sales, expenses, stock and udhari in one place, on any phone. See what you really earned and download Excel reports.">
    <meta property="og:title" content="DukanIQ: sales, stock and udhari for your shop">
    <meta property="og:description" content="See what your shop really earned today, from any phone.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url('/') }}">
    <link rel="canonical" href="{{ url('/') }}">
</head>

<body class="overflow-x-hidden bg-canvas font-sans antialiased">
    <header class="pt-safe sticky top-0 z-50 px-3 sm:px-5">
        <div class="mx-auto flex h-[4.5rem] max-w-6xl items-center justify-between gap-3">
            <a href="/" aria-label="DukanIQ home" class="rounded-xl bg-canvas/90 py-1 pr-2"><x-logo /></a>
            <nav class="flex items-center gap-1 rounded-2xl bg-rail p-1.5 text-[0.9375rem] font-medium text-white shadow-pop" aria-label="Main">
                <a href="#features" class="hidden rounded-xl px-3.5 py-2 hover:bg-white/10 sm:block">Features</a>
                <a href="#how" class="hidden rounded-xl px-3.5 py-2 hover:bg-white/10 sm:block">How it works</a>
                @guest<a href="{{ route('login') }}" class="rounded-xl px-3.5 py-2 hover:bg-white/10">Log in</a>@endguest
                <a href="{{ $start }}" class="rounded-xl bg-white px-4 py-2 text-[#101014]">{{ $startLabel }}</a>
            </nav>
            <button type="button" @click="toggleTheme()" class="btn btn-tertiary btn-icon hidden md:inline-flex" aria-label="Toggle dark mode">
                <x-icon name="moon" class="h-5 w-5" x-show="!isDark" /><x-icon name="sun" class="h-5 w-5" x-show="isDark" x-cloak />
            </button>
        </div>
    </header>

    <main>
        <section class="mx-auto max-w-6xl px-5 pt-12 text-center sm:pt-20">
            <h1 class="mx-auto max-w-[15ch] text-[clamp(2.9rem,1.6rem+6.2vw,6rem)] font-medium leading-[0.98] tracking-[-0.06em]">
                What did your shop <span class="text-fg-3">really</span> earn <span class="whitespace-nowrap text-brand-fg"><span class="sticker" style="--c: #ffb31a; color: #3a2400"><x-icon name="trending-up" stroke="2.6" /></span> today?</span>
            </h1>
            <p class="mx-auto mt-6 max-w-xl text-lg leading-relaxed text-fg-2">DukanIQ keeps sales, expenses, stock and udhari together and does the adding up. It works on the phone you already have.</p>
            <div class="mt-8 flex flex-col justify-center gap-2.5 sm:flex-row">
                <a href="{{ $start }}" class="btn btn-primary btn-lg">{{ $startLabel }} <x-icon name="arrow-right" class="h-4 w-4" stroke="2.2" /></a>
                @guest<a href="{{ route('login') }}" class="btn btn-secondary btn-lg">I have an account</a>@endguest
            </div>
            <div class="mx-auto mt-14 flex max-w-5xl items-end justify-center gap-[2vw] sm:mt-20" aria-hidden="true">
                <x-buddy who="crate" class="!w-[21%] translate-y-[12%]" /><x-buddy who="coin" class="!w-[25%] translate-y-[6%]" /><x-buddy who="khata" class="!w-[24%] translate-y-[8%]" /><x-buddy who="receipt" class="!w-[20%] translate-y-[14%]" />
            </div>
        </section>

        {{-- The product, drawn with its own components. Example figures. --}}
        <section class="relative bg-rail px-3 py-14 text-white sm:px-5 sm:py-24" aria-labelledby="look-heading">
            <div class="mx-auto max-w-6xl">
                <h2 id="look-heading" class="max-w-[17ch] text-[clamp(2.1rem,1.4rem+3.2vw,3.9rem)] font-medium leading-[1.02] tracking-[-0.05em]">One look and you know where you stand.</h2>
                <div class="mt-9 rounded-[1.9rem] bg-canvas p-3 text-fg sm:p-5" role="img" aria-label="Example of the DukanIQ overview with profit, sales, expenses and recent entries">
                    <div class="stat-strip" aria-hidden="true">
                        <x-stat label="Net profit" tone="iris">₹48,250<x-slot:note>This month</x-slot:note></x-stat>
                        <x-stat label="Money in" tone="mint">₹1,24,600<x-slot:note>86 sales</x-slot:note></x-stat>
                        <x-stat label="Money out" tone="coral">₹76,350<x-slot:note>Mostly stock</x-slot:note></x-stat>
                        <x-stat label="You'll get" tone="marigold">₹12,400<x-slot:note>From 6 customers</x-slot:note></x-stat>
                    </div>
                    <div class="card mt-3 overflow-hidden" aria-hidden="true">
                        <ul class="list">
                            @foreach ([['Counter sale', 'Today', '+₹1,450', true], ['Electricity bill', 'Today', '−₹2,180', false], ['Rice 5 kg, 4 bags', 'Yesterday', '+₹1,560', true]] as [$what, $when, $amount, $in])
                                <li class="list-row sm:px-6">
                                    <span class="icon-tile {{ $in ? 'icon-tile-pos' : 'icon-tile-neg' }}"><x-icon :name="$in ? 'arrow-in' : 'arrow-out'" class="h-4 w-4" stroke="2.2" /></span>
                                    <span class="min-w-0 flex-1"><span class="block truncate font-medium">{{ $what }}</span><span class="caption">{{ $when }}</span></span>
                                    <span class="num text-lg font-medium tracking-[-0.03em] {{ $in ? 'text-pos' : '' }}">{{ $amount }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    <p class="px-2 pb-1 pt-3 text-sm text-fg-3">Example shop</p>
                </div>
            </div>
        </section>

        <section id="features" class="mx-auto max-w-6xl scroll-mt-20 px-3 py-16 sm:px-5 sm:py-28">
            <h2 class="px-2 text-[clamp(2.1rem,1.4rem+3.2vw,3.9rem)] font-medium leading-[1.02] tracking-[-0.05em]">Four jobs, one app.</h2>
            <div class="mt-9 grid gap-3 sm:gap-4 md:grid-cols-5">
                @foreach ([
                    ['Sales and expenses', 'Type the amount and what it was for. Today, this month or any dates, the profit is worked out for you.', 'bg-room-iris', 'coin', 'md:col-span-3'],
                    ['Stock', 'Link a sale to a product and the count drops by itself. Items running low show up before they run out.', 'bg-room-marigold', 'crate', 'md:col-span-2'],
                    ['Udhari', 'A khata for every customer and supplier, with a running balance nobody has to argue about.', 'bg-room-mint', 'khata', 'md:col-span-2'],
                    ['Reports', 'Profit and loss, six-month cash flow, and Excel files ready to send to your accountant.', 'bg-room-coral', 'receipt', 'md:col-span-3'],
                ] as [$title, $body, $room, $who, $span])
                    <article class="{{ $room }} {{ $span }} relative flex min-h-[19rem] flex-col overflow-hidden rounded-[1.9rem] p-7 sm:p-9">
                        <h3 class="text-[1.9rem] font-medium leading-tight tracking-[-0.045em]">{{ $title }}</h3>
                        <p class="mt-3 max-w-[38ch] leading-relaxed text-fg/80">{{ $body }}</p>
                        <x-buddy :who="$who" class="!w-36 -mb-14 ml-auto mt-auto sm:!w-44" />
                    </article>
                @endforeach
            </div>
        </section>

        <section id="how" class="mx-auto max-w-6xl scroll-mt-20 px-5 pb-16 sm:pb-28">
            <h2 class="text-[clamp(2.1rem,1.4rem+3.2vw,3.9rem)] font-medium leading-[1.02] tracking-[-0.05em]">Ready before the next customer.</h2>
            <ol class="mt-10 grid gap-8 md:grid-cols-3">
                @foreach ([['Make an account', 'Your name, email and a password. We send a code to check the email is yours.'], ['Add what you sell', 'Name, cost, price and how many you have. You can also skip this and only track money.'], ['Tap New', 'Every sale or expense takes a few seconds. The totals keep themselves.']] as $i => [$title, $body])
                    <li class="border-t-2 border-fg pt-5">
                        <span class="num text-[0.9375rem] text-fg-3">Step {{ $i + 1 }}</span>
                        <h3 class="mt-1 text-2xl font-medium tracking-[-0.04em]">{{ $title }}</h3>
                        <p class="mt-2 leading-relaxed text-fg-2">{{ $body }}</p>
                    </li>
                @endforeach
            </ol>
        </section>

        <section class="px-3 pb-3 sm:px-5 sm:pb-5">
            <div class="mx-auto grid max-w-6xl items-center gap-8 overflow-hidden rounded-[1.9rem] bg-[#5a3ff0] p-8 text-white sm:p-14 md:grid-cols-[1fr_15rem]">
                <div>
                    <h2 class="text-[clamp(2.1rem,1.4rem+3.2vw,3.9rem)] font-medium leading-[1.02] tracking-[-0.05em]">Your books stay yours.</h2>
                    <p class="mt-4 max-w-[46ch] text-lg leading-relaxed text-[#e3dcff]">Only your login opens your shop's records. Download everything as Excel whenever you like, or delete the account and its data yourself.</p>
                    <a href="{{ $start }}" class="btn btn-lg mt-7 bg-white text-[#101014] hover:bg-[#eeebff]">{{ $startLabel }} <x-icon name="arrow-right" class="h-4 w-4" stroke="2.2" /></a>
                </div>
                <x-buddy who="lock" class="mx-auto !w-48 md:!w-full" />
            </div>
        </section>
    </main>

    <footer class="pb-safe mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-5 py-8 text-sm text-fg-3">
        <x-logo />
        <p>&copy; {{ date('Y') }} DukanIQ</p>
    </footer>
</body>

</html>
