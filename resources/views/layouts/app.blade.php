<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full scroll-smooth" x-data="themeHandler()">

<head>
    @include('layouts.partials.head')
</head>

<body class="min-h-full font-sans antialiased">
    @php
        // Single source of truth for primary navigation (sidebar + tab bar).
        $navItems = [
            ['route' => 'dashboard', 'match' => 'dashboard', 'label' => 'Home', 'long' => 'Dashboard', 'icon' => 'home'],
            ['route' => 'stock.index', 'match' => 'stock.*', 'label' => 'Stock', 'long' => 'Stock', 'icon' => 'box'],
            ['route' => 'udhari.index', 'match' => 'udhari.*', 'label' => 'Udhari', 'long' => 'Udhari', 'icon' => 'exchange'],
            ['route' => 'reports.index', 'match' => 'reports.*', 'label' => 'Reports', 'long' => 'Reports', 'icon' => 'chart'],
        ];
        $user = Auth::user();
        $initials = collect(preg_split('/\s+/', trim($user->name)))->filter()->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
    @endphp

    @include('layouts.sidebar')
    @include('layouts.mobile-nav')

    <div class="lg:pl-72">
        <main class="pb-tabbar mx-auto w-full max-w-6xl px-4 pt-4 sm:px-6 sm:pt-6 lg:px-10 lg:pt-10">
            {{ $slot }}
        </main>
    </div>

    @include('layouts.partials.flash')
</body>

</html>
