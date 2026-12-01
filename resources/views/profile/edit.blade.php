<x-app-layout>
    @php
        $initials = collect(preg_split('/\s+/', trim($user->name)))->filter()->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
    @endphp

    <div class="mx-auto max-w-3xl animate-fade-up">
        <x-page-header title="Profile & settings" />

        {{-- Identity --}}
        <div class="card card-pad mb-4 flex items-center gap-4">
            <span class="tile tile-brand h-16 w-16 rounded-full text-xl">{{ $initials }}</span>
            <div class="min-w-0">
                <p class="truncate text-lg font-bold text-ink-900 dark:text-white">{{ $user->name }}</p>
                <p class="truncate text-sm text-ink-500 dark:text-ink-400">{{ $user->email }}</p>
                <p class="mt-1 text-xs text-ink-400">Member since {{ $user->created_at?->format('M Y') }}</p>
            </div>
        </div>

        {{-- Preferences: the only place to switch theme / log out on phones. --}}
        <div class="card list mb-4 overflow-hidden">
            <label class="list-row cursor-pointer">
                <span class="tile tile-neutral h-10 w-10 rounded-xl">
                    <x-icon name="moon" class="h-4 w-4" x-show="!isDark" />
                    <x-icon name="sun" class="h-4 w-4" x-show="isDark" x-cloak />
                </span>
                <span class="flex-1">
                    <span class="block text-sm font-semibold text-ink-900 dark:text-white">Dark mode</span>
                    <span class="block text-xs text-ink-500 dark:text-ink-400">Easier on the eyes at night</span>
                </span>
                <input type="checkbox" class="peer sr-only" :checked="isDark" @change="toggleTheme()" aria-label="Dark mode">
                <span class="switch"><span class="switch-thumb"></span></span>
            </label>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="list-row list-row-interactive w-full text-left">
                    <span class="tile tile-danger h-10 w-10 rounded-xl"><x-icon name="logout" class="h-4 w-4" /></span>
                    <span class="flex-1 text-sm font-semibold text-rose-600 dark:text-rose-400">Log out</span>
                    <x-icon name="chevron-right" class="h-4 w-4 text-ink-300 dark:text-ink-600" />
                </button>
            </form>
        </div>

        <div class="space-y-4">
            <div class="card card-pad">
                @include('profile.partials.update-profile-information-form')
            </div>

            <div class="card card-pad">
                @include('profile.partials.update-password-form')
            </div>

            <div class="card card-pad border-rose-200/80 dark:border-rose-500/20">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
</x-app-layout>
