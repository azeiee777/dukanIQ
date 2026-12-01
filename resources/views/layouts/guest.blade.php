<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full" x-data="themeHandler()">

<head>
    @include('layouts.partials.head')
</head>

<body class="min-h-full font-sans antialiased">
    <div class="flex min-h-[100dvh]">
        {{-- Brand panel (desktop) --}}
        <aside class="hero-card !rounded-none relative hidden w-[44%] max-w-2xl flex-col justify-between p-12 lg:flex xl:p-16">
            <a href="/" class="inline-flex" aria-label="DukanIQ home">
                <span class="inline-flex items-center gap-2.5">
                    <x-logo :wordmark="false" />
                    <span class="text-lg font-extrabold tracking-tight text-white">Dukan<span class="text-brand-300">IQ</span></span>
                </span>
            </a>

            <div class="max-w-md">
                <h2 class="text-4xl font-extrabold leading-[1.1] tracking-tight xl:text-5xl">
                    Your shop's books,<br><span class="text-brand-300">finally simple.</span>
                </h2>
                <p class="mt-5 text-base leading-relaxed text-white/60">
                    Sales, expenses, stock and udhari in one calm place — built to be used with one hand, at the counter.
                </p>

                <ul class="mt-10 space-y-4">
                    @foreach ([
                        ['trending-up', 'See today\'s profit at a glance'],
                        ['box', 'Stock that updates as you sell'],
                        ['exchange', 'Udhari ledger for every customer'],
                        ['download', 'One-tap Excel reports'],
                    ] as [$icon, $text])
                        <li class="flex items-center gap-3 text-sm font-medium text-white/80">
                            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-white/10 ring-1 ring-inset ring-white/15">
                                <x-icon :name="$icon" class="h-4 w-4" />
                            </span>
                            {{ $text }}
                        </li>
                    @endforeach
                </ul>
            </div>

            <p class="text-xs text-white/40">&copy; {{ date('Y') }} DukanIQ · Your data stays private to your account.</p>
        </aside>

        {{-- Form column --}}
        <main class="relative flex flex-1 flex-col">
            <div class="pt-safe flex items-center justify-between px-5 pt-4 sm:px-8 sm:pt-6">
                <a href="/" class="lg:invisible" aria-label="DukanIQ home"><x-logo size="sm" /></a>
                <button type="button" @click="toggleTheme()" class="icon-btn" aria-label="Toggle dark mode">
                    <x-icon name="moon" x-show="!isDark" />
                    <x-icon name="sun" x-show="isDark" x-cloak />
                </button>
            </div>

            <div class="flex flex-1 items-start justify-center px-5 pb-10 pt-6 sm:items-center sm:px-8 sm:pt-0">
                <div class="w-full max-w-[26rem] animate-fade-up">
                    {{ $slot }}
                </div>
            </div>

            <p class="pb-safe px-5 pb-6 text-center text-xs text-ink-400 lg:hidden">&copy; {{ date('Y') }} DukanIQ · Secure &amp; encrypted</p>
        </main>
    </div>
</body>

</html>
