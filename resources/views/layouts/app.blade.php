<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full" x-data="themeHandler()">

<head>
    @include('layouts.partials.head')
</head>

<body class="min-h-full font-sans antialiased">
    @php
        // Primary navigation, grouped. Single source for sidebar + tab bar.
        $navGroups = [
            'Workspace' => [
                ['route' => 'dashboard', 'match' => 'dashboard', 'label' => 'Overview', 'short' => 'Home', 'icon' => 'home'],
                ['route' => 'stock.index', 'match' => 'stock.*', 'label' => 'Stock', 'short' => 'Stock', 'icon' => 'box'],
                ['route' => 'udhari.index', 'match' => 'udhari.*', 'label' => 'Udhari', 'short' => 'Udhari', 'icon' => 'exchange'],
            ],
            'Insights' => [
                ['route' => 'reports.index', 'match' => 'reports.*', 'label' => 'Reports', 'short' => 'Reports', 'icon' => 'chart'],
            ],
        ];
        $navItems = collect($navGroups)->flatten(1)->all();
        $user = Auth::user();
        $initials = collect(preg_split('/\s+/', trim($user->name)))->filter()->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
    @endphp

    <div id="nav-progress" aria-hidden="true"
        class="pointer-events-none fixed inset-x-0 top-0 z-[100] h-0.5 origin-left scale-x-0 bg-brand opacity-0 transition-opacity duration-300 [&.is-loading]:animate-progress [&.is-loading]:opacity-100"></div>

    @include('layouts.sidebar')
    @include('layouts.mobile-nav')

    <div class="transition-[padding] duration-200 ease-out-expo lg:pl-60 collapsed:lg:pl-[4.25rem]">
        <main class="pb-tabbar mx-auto w-full max-w-[76rem] px-4 pt-5 sm:px-6 lg:px-8 lg:pt-8">
            {{ $slot }}
        </main>
    </div>

    @include('layouts.partials.flash')
    @include('layouts.partials.confirm')
</body>

</html>
