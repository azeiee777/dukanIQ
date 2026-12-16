<!DOCTYPE html>
<html lang="en-IN" x-data="themeHandler()">

@php
    // Each screen has its own room and character.
    [$pageTitle, $tone, $who, $line] = match (true) {
        request()->routeIs('register') => ['Create your account', 'bg-room-marigold', 'crate', 'Your first entry takes about ten seconds.'],
        request()->routeIs('password.*') => ['Reset your password', 'bg-room-coral', 'lock', 'Locked out? It happens to every shop once.'],
        request()->routeIs('otp.*', 'verification.*') => ['Enter your code', 'bg-room-mint', 'lock', 'One quick check that it is really you.'],
        default => ['Log in', 'bg-room-iris', 'coin', 'Know what your shop really earned today.'],
    };
@endphp

<head>
    @include('layouts.partials.head')
    <meta name="robots" content="noindex">
</head>

<body class="bg-canvas font-sans antialiased">
    <div class="grid min-h-[100dvh] lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] lg:p-2.5">
        <main class="flex flex-col">
            <div class="pt-safe flex items-center justify-between px-5 py-4 sm:px-8">
                <a href="/" aria-label="DukanIQ home"><x-logo /></a>
                <button type="button" @click="toggleTheme()" class="btn btn-tertiary btn-icon" aria-label="Toggle dark mode">
                    <x-icon name="moon" class="h-5 w-5" x-show="!isDark" />
                    <x-icon name="sun" class="h-5 w-5" x-show="isDark" x-cloak />
                </button>
            </div>
            <div class="flex flex-1 items-start justify-center px-5 pb-12 pt-8 sm:items-center sm:pt-4">
                <div class="w-full max-w-[25rem] animate-fade-in">{{ $slot }}</div>
            </div>
        </main>

        <aside class="{{ $tone }} relative hidden flex-col justify-between overflow-hidden rounded-[1.9rem] p-12 lg:flex xl:p-16" aria-hidden="true">
            <p class="max-w-[14ch] text-[clamp(2.6rem,4.2vw,4.2rem)] font-medium leading-[1.02] tracking-[-0.055em]">{{ $line }}</p>
            <x-buddy :who="$who" class="!w-[min(24rem,70%)] self-end" />
        </aside>
    </div>
</body>

</html>
