<x-app-layout>
    @php
        $initials = collect(preg_split('/\s+/', trim($user->name)))->filter()->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
    @endphp

    <div class="animate-fade-in">
        <x-page-header title="Settings" description="Your details, how DukanIQ looks, and your account's safety." tone="iris" who="lock" />

        <div class="mx-auto max-w-5xl divide-y divide-line px-1 pt-5 sm:px-3">
            {{-- Profile --}}
            <section class="grid gap-4 pb-8 lg:grid-cols-[17rem_1fr] lg:gap-10">
                <div>
                    <h2 class="section-title">Profile</h2>
                    <p class="mt-1 text-[0.9375rem] text-fg-2">Your name and the email you log in with.</p>
                </div>
                <div class="card">
                    <div class="flex items-center gap-3.5 border-b border-line px-4 py-4 sm:px-5">
                        <span class="avatar h-11 w-11 text-sm">{{ $initials }}</span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-fg">{{ $user->name }}</p>
                            <p class="truncate text-[0.8125rem] text-fg-3">Member since {{ $user->created_at?->format('F Y') }}</p>
                        </div>
                    </div>
                    <div class="card-body">
                        @include('profile.partials.update-profile-information-form')
                    </div>
                </div>
            </section>

            {{-- Appearance --}}
            <section class="grid gap-4 py-8 lg:grid-cols-[17rem_1fr] lg:gap-10">
                <div>
                    <h2 class="section-title">Appearance</h2>
                    <p class="mt-1 text-[0.9375rem] text-fg-2">Saved on this device.</p>
                </div>
                <div class="card card-body">
                    <p class="label">Theme</p>
                    <div class="grid grid-cols-3 gap-2 sm:max-w-md" role="radiogroup" aria-label="Theme">
                        @foreach (['light' => ['sun', 'Light'], 'dark' => ['moon', 'Dark'], 'system' => ['monitor', 'Automatic']] as $mode => [$icon, $label])
                            <button type="button" role="radio" @click="setTheme('{{ $mode }}')" :aria-checked="themeMode === '{{ $mode }}'"
                                :class="themeMode === '{{ $mode }}' ? '!border-brand !bg-brand-soft !text-brand-fg' : ''"
                                class="flex flex-col items-center gap-2 rounded-2xl border border-line-strong bg-surface p-4 text-[0.9375rem] font-medium text-fg-2 transition hover:bg-surface-2">
                                <x-icon :name="$icon" class="h-5 w-5" />
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                    <p class="hint">Automatic follows your phone or computer's setting.</p>
                </div>
            </section>

            {{-- Security --}}
            <section class="grid gap-4 py-8 lg:grid-cols-[17rem_1fr] lg:gap-10">
                <div>
                    <h2 class="section-title">Password</h2>
                    <p class="mt-1 text-[0.9375rem] text-fg-2">Use a long, unique password to keep your books safe.</p>
                </div>
                <div class="card card-body">
                    @include('profile.partials.update-password-form')
                </div>
            </section>

            {{-- Session --}}
            <section class="grid gap-4 py-8 lg:grid-cols-[17rem_1fr] lg:gap-10">
                <div>
                    <h2 class="section-title">Session</h2>
                    <p class="mt-1 text-[0.9375rem] text-fg-2">Signed in as {{ $user->email }}.</p>
                </div>
                <div class="card card-body flex items-center justify-between gap-4">
                    <p class="text-[0.9375rem] text-fg-2">Log out of DukanIQ on this device.</p>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-secondary"><x-icon name="logout" class="h-4 w-4" /> Log out</button>
                    </form>
                </div>
            </section>

            {{-- Danger --}}
            <section class="grid gap-4 pt-8 lg:grid-cols-[17rem_1fr] lg:gap-10">
                <div>
                    <h2 class="section-title text-neg">Danger zone</h2>
                    <p class="mt-1 text-[0.9375rem] text-fg-2">Irreversible actions.</p>
                </div>
                <div class="card card-body border-neg/30">
                    @include('profile.partials.delete-user-form')
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
