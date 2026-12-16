<nav class="tabbar" aria-label="Main pages">
    @foreach (array_merge(array_slice($navItems, 0, 2), [null], array_slice($navItems, 2, 2)) as $tab)
        @if ($tab)
            @php $active = request()->routeIs($tab['match']); @endphp
            <a href="{{ route($tab['route']) }}" class="tab {{ $active ? 'tab-active' : '' }}" @if ($active) aria-current="page" @endif>
                <x-icon :name="$tab['icon']" class="h-[1.3rem] w-[1.3rem]" stroke="1.8" /> {{ $tab['short'] }}
            </a>
        @else
            <a href="{{ route('dashboard', ['new' => 1]) }}" class="tab tab-main" aria-label="New entry" @click="newEntry($event)">
                <x-icon name="plus" class="h-[1.3rem] w-[1.3rem]" stroke="2.4" /> New
            </a>
        @endif
    @endforeach
</nav>
