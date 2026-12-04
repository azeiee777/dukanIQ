<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full" x-data="themeHandler()">

<head>
    @include('layouts.partials.head')
</head>

<body class="min-h-full font-sans antialiased">
    <div class="flex min-h-[100dvh]">
        {{-- Form column --}}
        <main class="relative flex flex-1 flex-col">
            <div class="pt-safe flex items-center justify-between px-5 pt-4 sm:px-8 sm:pt-6">
                <a href="/" aria-label="DukanIQ home"><x-logo /></a>
                <button type="button" @click="toggleTheme()" class="btn btn-tertiary btn-icon" aria-label="Toggle dark mode">
                    <x-icon name="moon" class="h-[1.1rem] w-[1.1rem]" x-show="!isDark" />
                    <x-icon name="sun" class="h-[1.1rem] w-[1.1rem]" x-show="isDark" x-cloak />
                </button>
            </div>

            <div class="flex flex-1 items-start justify-center px-5 pb-10 pt-10 sm:items-center sm:px-8 sm:pt-0">
                <div class="w-full max-w-[24rem] animate-fade-in">
                    {{ $slot }}
                </div>
            </div>

            <p class="pb-safe px-5 pb-6 text-center text-xs text-fg-3">&copy; {{ date('Y') }} DukanIQ · Your data stays private to your account.</p>
        </main>

        {{-- Product panel (desktop) --}}
        <aside class="relative hidden w-[46%] max-w-[44rem] overflow-hidden border-l border-line bg-surface-2 lg:block">
            <div class="absolute inset-0 opacity-60" aria-hidden="true"
                style="background-image: linear-gradient(rgb(var(--line)) 1px, transparent 1px), linear-gradient(90deg, rgb(var(--line)) 1px, transparent 1px); background-size: 32px 32px; mask-image: radial-gradient(ellipse at 60% 40%, black 20%, transparent 70%);"></div>

            <div class="relative flex h-full flex-col justify-center px-12 xl:px-16">
                <p class="overline mb-3 text-brand-fg">Built for shopkeepers</p>
                <h2 class="max-w-md text-3xl font-semibold leading-tight tracking-[-0.03em] text-fg xl:text-4xl">
                    Your shop's books — clear, current, and always in your pocket.
                </h2>

                {{-- Preview built from real components --}}
                <div class="mt-10 max-w-md space-y-3" aria-hidden="true">
                    <div class="grid grid-cols-2 gap-3">
                        <div class="card card-body">
                            <p class="text-[0.8125rem] font-medium text-fg-2">Net profit</p>
                            <p class="metric mt-2">₹48,250</p>
                            <p class="mt-1 text-xs text-fg-3">This month</p>
                        </div>
                        <div class="card card-body">
                            <p class="text-[0.8125rem] font-medium text-fg-2">You'll get</p>
                            <p class="metric mt-2 text-pos">₹12,400</p>
                            <p class="mt-1 text-xs text-fg-3">From 6 customers</p>
                        </div>
                    </div>
                    <div class="card overflow-hidden">
                        @foreach ([['Counter sale', 'Sales', '+₹1,450', true], ['Shop rent', 'Rent', '−₹8,000', false], ['Rice 5kg × 4', 'Sales', '+₹1,560', true]] as [$d, $c, $a, $in])
                            <div class="flex items-center gap-3 border-b border-line px-4 py-3 last:border-b-0">
                                <span class="icon-tile {{ $in ? 'icon-tile-pos' : 'icon-tile-neg' }} h-7 w-7 rounded-md"><x-icon :name="$in ? 'arrow-in' : 'arrow-out'" class="h-3.5 w-3.5" stroke="2" /></span>
                                <span class="flex-1 text-sm font-medium text-fg">{{ $d }}</span>
                                <span class="badge badge-neutral">{{ $c }}</span>
                                <span class="num w-20 text-right text-sm font-medium {{ $in ? 'text-pos' : 'text-fg' }}">{{ $a }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <ul class="mt-10 grid max-w-md grid-cols-2 gap-x-6 gap-y-3 text-sm text-fg-2">
                    @foreach ([['trending-up', 'Daily profit at a glance'], ['box', 'Stock that updates itself'], ['exchange', 'Udhari for every customer'], ['download', 'One-tap Excel reports']] as [$icon, $text])
                        <li class="flex items-center gap-2"><x-icon :name="$icon" class="h-4 w-4 text-fg-3" /> {{ $text }}</li>
                    @endforeach
                </ul>
            </div>
        </aside>
    </div>
</body>

</html>
