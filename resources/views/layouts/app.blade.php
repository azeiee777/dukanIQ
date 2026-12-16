<!DOCTYPE html>
<html lang="en-IN" x-data="themeHandler()">

@php
    $navItems = [
        ['route' => 'dashboard', 'match' => 'dashboard', 'label' => 'Overview', 'short' => 'Home', 'icon' => 'home'],
        ['route' => 'stock.index', 'match' => 'stock.*', 'label' => 'Stock', 'short' => 'Stock', 'icon' => 'box'],
        ['route' => 'udhari.index', 'match' => 'udhari.*', 'label' => 'Udhari', 'short' => 'Udhari', 'icon' => 'exchange'],
        ['route' => 'reports.index', 'match' => 'reports.*', 'label' => 'Reports', 'short' => 'Reports', 'icon' => 'chart'],
        ['route' => 'profile.edit', 'match' => 'profile.*', 'label' => 'Settings', 'short' => 'Settings', 'icon' => 'settings'],
    ];
    $pageTitle = collect($navItems)->first(fn ($item) => request()->routeIs($item['match']))['label'] ?? null;
    $user = Auth::user();
    $initials = collect(preg_split('/\s+/', trim($user->name)))->filter()->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
@endphp

<head>
    @include('layouts.partials.head')
</head>

<body class="app font-sans antialiased">
    <a href="#main" class="fixed left-2 top-2 z-[100] -translate-y-20 rounded-lg bg-fg px-4 py-2 text-canvas focus:translate-y-0">Skip to content</a>
    <div id="nav-progress" aria-hidden="true"
        class="pointer-events-none fixed inset-x-0 top-0 z-[100] h-[3px] origin-left scale-x-0 bg-brand opacity-0 transition-opacity duration-300 [&.is-loading]:animate-progress [&.is-loading]:opacity-100"></div>

    @include('layouts.sidebar')

    <div class="app-sheet">
        @include('layouts.mobile-nav')
        <main id="main" tabindex="-1" class="app-main pb-tabbar outline-none">
            {{ $slot }}
        </main>
    </div>

    @include('layouts.partials.tabbar')
    @include('layouts.partials.jump')
    @include('layouts.partials.flash')
    @include('layouts.partials.confirm')
</body>

</html>
