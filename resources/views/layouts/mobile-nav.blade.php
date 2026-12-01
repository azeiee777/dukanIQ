{{-- Mobile / tablet chrome: compact top app bar + bottom tab bar. Hidden from `lg` up. --}}
<header
    class="pt-safe sticky top-0 z-40 border-b border-ink-200/70 bg-ink-50/85 backdrop-blur-xl dark:border-white/[0.06] dark:bg-ink-950/80 lg:hidden">
    <div class="flex h-14 items-center justify-between gap-3 px-4 sm:px-6">
        <a href="{{ route('dashboard') }}" aria-label="DukanIQ home">
            <x-logo size="sm" />
        </a>

        <div class="flex items-center gap-1">
            <button type="button" @click="toggleTheme()" class="icon-btn" aria-label="Toggle dark mode">
                <x-icon name="moon" x-show="!isDark" />
                <x-icon name="sun" x-show="isDark" x-cloak />
            </button>
            <a href="{{ route('profile.edit') }}" aria-label="Profile and settings"
                class="ml-1 flex h-9 w-9 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-700 ring-2 transition dark:bg-brand-500/20 dark:text-brand-200 {{ request()->routeIs('profile.*') ? 'ring-brand-500' : 'ring-transparent' }}">
                {{ $initials }}
            </a>
        </div>
    </div>
</header>

<nav class="tabbar" aria-label="Primary">
    <div class="mx-auto grid max-w-lg grid-cols-4 px-2">
        @foreach ($navItems as $item)
            @php $active = request()->routeIs($item['match']); @endphp
            <a href="{{ route($item['route']) }}" class="tab {{ $active ? 'tab-active' : '' }}"
                @if ($active) aria-current="page" @endif>
                <span class="tab-icon">
                    <x-icon :name="$item['icon']" class="h-[1.35rem] w-[1.35rem]" :stroke="$active ? 2.1 : 1.8" />
                </span>
                {{ $item['label'] }}
            </a>
        @endforeach
    </div>
</nav>
