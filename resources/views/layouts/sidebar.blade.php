<aside aria-label="Sidebar"
    class="fixed inset-y-0 left-0 z-40 hidden w-[16.5rem] flex-col bg-rail px-3.5 pb-3.5 pt-5 transition-[width] duration-200 ease-out-expo lg:flex collapsed:w-20">
    <div class="flex items-center justify-between px-2 pb-4 collapsed:justify-center collapsed:px-0">
        <a href="{{ route('dashboard') }}" aria-label="DukanIQ home" class="collapsed:hidden"><x-logo :on-dark="true" /></a>
        <button type="button" @click="toggleSidebar()" class="grid h-9 w-9 place-items-center rounded-xl text-rail-fg transition-colors hover:bg-white/10 hover:text-white"
            :aria-label="sidebarCollapsed ? 'Expand sidebar' : 'Collapse sidebar'" :aria-expanded="!sidebarCollapsed">
            <x-icon name="panel" class="h-[1.1rem] w-[1.1rem]" />
        </button>
    </div>

    <button type="button" @click="$dispatch('open-jump')" aria-label="Search or jump"
        class="mb-2 flex min-h-[2.75rem] items-center gap-2.5 rounded-[0.8rem] border border-white/10 bg-white/[0.05] px-3 text-left text-sm text-rail-fg transition-colors hover:border-white/25 hover:text-white collapsed:justify-center collapsed:px-0">
        <x-icon name="search" class="h-4 w-4" />
        <span class="flex-1 whitespace-nowrap collapsed:hidden">Search or jump</span>
        <kbd class="rounded-md bg-white/10 px-1.5 py-0.5 font-sans text-xs collapsed:hidden">Ctrl K</kbd>
    </button>

    <nav class="flex-1 overflow-y-auto py-1 no-scrollbar" aria-label="Primary">
        <ul class="space-y-1">
            @foreach ($navItems as $item)
                @php $active = request()->routeIs($item['match']); @endphp
                <li>
                    <a href="{{ route($item['route']) }}" title="{{ $item['label'] }}" @if ($active) aria-current="page" @endif
                        class="rail-item {{ $active ? 'rail-item-active' : '' }} collapsed:justify-center collapsed:px-0">
                        <x-icon :name="$item['icon']" class="h-[1.15rem] w-[1.15rem]" stroke="1.8" />
                        <span class="collapsed:sr-only">{{ $item['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    <div class="space-y-3">
        <div class="flex gap-1 rounded-[0.8rem] bg-white/[0.05] p-1 collapsed:hidden" role="radiogroup" aria-label="Theme">
            @foreach (['light' => ['sun', 'Light'], 'dark' => ['moon', 'Dark'], 'system' => ['monitor', 'Auto']] as $mode => [$icon, $label])
                <button type="button" role="radio" @click="setTheme('{{ $mode }}')" :aria-checked="themeMode === '{{ $mode }}'"
                    :class="themeMode === '{{ $mode }}' ? 'bg-rail-2 text-white' : 'text-rail-fg hover:text-white'"
                    class="flex min-h-[2rem] flex-1 items-center justify-center gap-1.5 rounded-[0.6rem] text-[0.8125rem] font-medium transition-colors">
                    <x-icon :name="$icon" class="h-3.5 w-3.5" /> {{ $label }}
                </button>
            @endforeach
        </div>

        <div class="flex items-center gap-3 border-t border-white/10 px-1 pt-3.5 collapsed:flex-col">
            <span class="avatar h-9 w-9 !bg-[#e3dcff] text-sm !text-[#4329d0]">{{ $initials }}</span>
            <a href="{{ route('profile.edit') }}" class="min-w-0 flex-1 text-white collapsed:hidden">
                <strong class="block truncate text-[0.9375rem] font-medium leading-tight">{{ $user->name }}</strong>
                <span class="block truncate text-[0.8125rem] text-rail-fg">{{ $user->email }}</span>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" title="Log out" aria-label="Log out" class="grid h-9 w-9 place-items-center rounded-xl text-rail-fg transition-colors hover:bg-white/10 hover:text-white">
                    <x-icon name="logout" class="h-[1.1rem] w-[1.1rem]" />
                </button>
            </form>
        </div>
    </div>
</aside>
