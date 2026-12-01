<aside
    class="fixed inset-y-0 left-0 z-40 hidden w-72 flex-col border-r border-ink-200/80 bg-white/70 backdrop-blur-xl dark:border-white/[0.06] dark:bg-ink-950/60 lg:flex">
    <div class="flex h-20 flex-shrink-0 items-center px-6">
        <a href="{{ route('dashboard') }}" aria-label="DukanIQ home">
            <x-logo />
        </a>
    </div>

    <nav class="flex-1 space-y-1 overflow-y-auto px-4 py-2 no-scrollbar" aria-label="Primary">
        <p class="eyebrow px-3 pb-2 pt-1">Menu</p>
        @foreach ($navItems as $item)
            @php $active = request()->routeIs($item['match']); @endphp
            <a href="{{ route($item['route']) }}" class="nav-link {{ $active ? 'nav-link-active' : '' }}"
                @if ($active) aria-current="page" @endif>
                <x-icon :name="$item['icon']" />
                {{ $item['long'] }}
            </a>
        @endforeach
    </nav>

    <div class="space-y-1 border-t border-ink-200/80 p-4 dark:border-white/[0.06]">
        <button type="button" @click="toggleTheme()" class="nav-link w-full">
            <x-icon name="moon" x-show="!isDark" />
            <x-icon name="sun" x-show="isDark" x-cloak />
            <span x-text="isDark ? 'Light mode' : 'Dark mode'">Theme</span>
        </button>

        <a href="{{ route('profile.edit') }}"
            class="group mt-2 flex items-center gap-3 rounded-2xl border border-ink-200/80 bg-white p-2.5 transition hover:border-ink-300 dark:border-white/[0.06] dark:bg-white/[0.03] dark:hover:border-white/15 {{ request()->routeIs('profile.*') ? 'ring-2 ring-brand-500/40' : '' }}">
            <span class="tile tile-brand h-10 w-10 rounded-xl text-xs">{{ $initials }}</span>
            <span class="min-w-0 flex-1">
                <span class="block truncate text-sm font-semibold text-ink-900 dark:text-white">{{ $user->name }}</span>
                <span class="block truncate text-xs text-ink-500 dark:text-ink-400">{{ $user->email }}</span>
            </span>
            <x-icon name="chevron-right" class="h-4 w-4 text-ink-400 transition group-hover:translate-x-0.5" />
        </a>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="nav-link w-full hover:!bg-rose-50 hover:!text-rose-600 dark:hover:!bg-rose-500/10 dark:hover:!text-rose-400">
                <x-icon name="logout" />
                Log out
            </button>
        </form>
    </div>
</aside>
