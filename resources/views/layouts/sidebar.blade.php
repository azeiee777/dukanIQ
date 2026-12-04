<aside aria-label="Sidebar"
    class="fixed inset-y-0 left-0 z-40 hidden w-60 flex-col border-r border-line bg-canvas transition-[width] duration-200 ease-out-expo lg:flex collapsed:w-[4.25rem]">

    {{-- Brand + collapse --}}
    <div class="flex h-14 flex-shrink-0 items-center justify-between gap-2 px-4 collapsed:justify-center collapsed:px-0">
        <a href="{{ route('dashboard') }}" aria-label="DukanIQ home" class="collapsed:hidden">
            <x-logo />
        </a>
        <a href="{{ route('dashboard') }}" aria-label="DukanIQ home" class="hidden collapsed:inline-flex">
            <x-logo :wordmark="false" />
        </a>
        <button type="button" @click="toggleSidebar()" class="btn btn-tertiary btn-sm btn-icon collapsed:hidden" title="Collapse sidebar" aria-label="Collapse sidebar">
            <x-icon name="panel" class="h-4 w-4" />
        </button>
    </div>

    <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-3 no-scrollbar" aria-label="Primary">
        @foreach ($navGroups as $group => $items)
            <div>
                <p class="overline mb-1.5 px-2.5 collapsed:hidden">{{ $group }}</p>
                <div class="mb-1.5 hidden border-t border-line collapsed:mx-2 collapsed:block {{ $loop->first ? '!hidden' : '' }}"></div>
                <div class="space-y-0.5">
                    @foreach ($items as $item)
                        @php $active = request()->routeIs($item['match']); @endphp
                        <a href="{{ route($item['route']) }}" title="{{ $item['label'] }}"
                            class="nav-item {{ $active ? 'nav-item-active' : '' }} collapsed:justify-center collapsed:px-0"
                            @if ($active) aria-current="page" @endif>
                            <x-icon :name="$item['icon']" class="h-[1.05rem] w-[1.05rem]" />
                            <span class="collapsed:sr-only">{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </nav>

    <div class="space-y-2 border-t border-line p-3">
        <button type="button" @click="toggleSidebar()" class="nav-item hidden w-full justify-center px-0 collapsed:flex" title="Expand sidebar" aria-label="Expand sidebar">
            <x-icon name="panel" class="h-[1.05rem] w-[1.05rem]" />
        </button>

        {{-- Theme --}}
        <div class="segmented w-full collapsed:hidden" role="radiogroup" aria-label="Theme">
            @foreach (['light' => ['sun', 'Light'], 'dark' => ['moon', 'Dark'], 'system' => ['monitor', 'Auto']] as $mode => [$icon, $label])
                <button type="button" role="radio" @click="setTheme('{{ $mode }}')" :aria-checked="themeMode === '{{ $mode }}'"
                    :class="themeMode === '{{ $mode }}' ? 'segment-active' : ''" class="segment h-7 flex-1 px-2 text-xs">
                    <x-icon :name="$icon" class="h-3.5 w-3.5" /> {{ $label }}
                </button>
            @endforeach
        </div>
        <button type="button" @click="toggleTheme()" class="nav-item hidden w-full justify-center px-0 collapsed:flex" aria-label="Toggle theme">
            <x-icon name="moon" class="h-[1.05rem] w-[1.05rem]" x-show="!isDark" />
            <x-icon name="sun" class="h-[1.05rem] w-[1.05rem]" x-show="isDark" x-cloak />
        </button>

        {{-- Account --}}
        <x-dropdown align="up" width="w-56">
            <x-slot:trigger>
                <button type="button" class="flex w-full items-center gap-2.5 rounded-lg p-1.5 text-left transition-colors hover:bg-surface-2 collapsed:justify-center {{ request()->routeIs('profile.*') ? 'bg-surface-2' : '' }}">
                    <span class="avatar h-8 w-8 text-xs">{{ $initials }}</span>
                    <span class="min-w-0 flex-1 collapsed:hidden">
                        <span class="block truncate text-sm font-medium text-fg">{{ $user->name }}</span>
                        <span class="block truncate text-xs text-fg-3">{{ $user->email }}</span>
                    </span>
                    <x-icon name="selector" class="h-4 w-4 text-fg-3 collapsed:hidden" />
                </button>
            </x-slot:trigger>

            <div class="px-2.5 pb-1.5 pt-1">
                <p class="truncate text-sm font-medium text-fg">{{ $user->name }}</p>
                <p class="truncate text-xs text-fg-3">{{ $user->email }}</p>
            </div>
            <div class="menu-sep"></div>
            <a href="{{ route('profile.edit') }}" class="menu-item"><x-icon name="settings" class="h-4 w-4" /> Settings</a>
            <div class="menu-sep"></div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="menu-item"><x-icon name="logout" class="h-4 w-4" /> Log out</button>
            </form>
        </x-dropdown>
    </div>
</aside>
