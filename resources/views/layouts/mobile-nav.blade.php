{{-- Phones & tablets: compact top bar + bottom tab bar. Hidden from `lg` up. --}}
<header class="pt-safe sticky top-0 z-40 border-b border-line bg-canvas/85 backdrop-blur-xl lg:hidden">
    <div class="flex h-14 items-center justify-between gap-3 px-4 sm:px-6">
        <a href="{{ route('dashboard') }}" aria-label="DukanIQ home"><x-logo size="sm" /></a>

        <div class="flex items-center gap-1">
            <button type="button" @click="toggleTheme()" class="btn btn-tertiary btn-icon" aria-label="Toggle dark mode">
                <x-icon name="moon" class="h-[1.1rem] w-[1.1rem]" x-show="!isDark" />
                <x-icon name="sun" class="h-[1.1rem] w-[1.1rem]" x-show="isDark" x-cloak />
            </button>
            <x-dropdown width="w-56">
                <x-slot:trigger>
                    <button type="button" class="ml-1 flex h-10 w-10 items-center justify-center rounded-full" aria-label="Account menu">
                        <span class="avatar h-8 w-8 text-xs {{ request()->routeIs('profile.*') ? '!ring-2 !ring-brand' : '' }}">{{ $initials }}</span>
                    </button>
                </x-slot:trigger>
                <div class="px-2.5 pb-1.5 pt-1">
                    <p class="truncate text-sm font-medium text-fg">{{ $user->name }}</p>
                    <p class="truncate text-xs text-fg-3">{{ $user->email }}</p>
                </div>
                <div class="menu-sep"></div>
                <a href="{{ route('profile.edit') }}" class="menu-item"><x-icon name="settings" class="h-4 w-4" /> Settings</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="menu-item"><x-icon name="logout" class="h-4 w-4" /> Log out</button>
                </form>
            </x-dropdown>
        </div>
    </div>
</header>

<nav class="tabbar" aria-label="Primary">
    <div class="mx-auto grid max-w-lg grid-cols-4">
        @foreach ($navItems as $item)
            @php $active = request()->routeIs($item['match']); @endphp
            <a href="{{ route($item['route']) }}" class="tab {{ $active ? 'tab-active' : '' }}" @if ($active) aria-current="page" @endif>
                <x-icon :name="$item['icon']" class="h-[1.3rem] w-[1.3rem]" :stroke="$active ? 2 : 1.6" />
                {{ $item['short'] }}
                <span class="absolute top-0 h-0.5 w-8 rounded-full {{ $active ? 'bg-brand' : 'bg-transparent' }}" aria-hidden="true"></span>
            </a>
        @endforeach
    </div>
</nav>
