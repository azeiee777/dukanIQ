<x-guest-layout>
    <div x-data="{ email: @js(old('email', '')) }">
        <x-auth-header title="Welcome back" subtitle="Log in with your password, or get a one-time code by email." />

        @if (session('status'))
            <x-alert>{{ session('status') }}</x-alert>
        @endif
        @if (session('error'))
            <x-alert type="error">{{ session('error') }}</x-alert>
        @endif

        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf

            <x-auth-input name="email" label="Email" icon="mail" type="email" x-model="email" value="{{ old('email') }}"
                required autofocus autocomplete="username" inputmode="email" placeholder="you@example.com" />

            <x-auth-input name="password" label="Password" icon="lock" :reveal="true" required
                autocomplete="current-password" placeholder="Your password">
                @if (Route::has('password.request'))
                    <x-slot:aside>
                        <a href="{{ route('password.request') }}" class="text-xs font-semibold text-brand-600 hover:text-brand-700 dark:text-brand-400">Forgot password?</a>
                    </x-slot:aside>
                @endif
            </x-auth-input>

            <button type="submit" class="btn btn-primary btn-lg btn-block !mt-6">Log in</button>
        </form>

        <div class="my-6 flex items-center gap-3">
            <span class="h-px flex-1 bg-ink-200 dark:bg-white/10"></span>
            <span class="text-2xs font-semibold uppercase tracking-[0.16em] text-ink-400">or</span>
            <span class="h-px flex-1 bg-ink-200 dark:bg-white/10"></span>
        </div>

        <form method="POST" action="{{ route('otp.send') }}">
            @csrf
            <input type="hidden" name="email" :value="email">
            <input type="hidden" name="purpose" value="{{ \App\Models\Otp::PURPOSE_LOGIN }}">

            <button type="submit" :disabled="!email" class="btn btn-secondary btn-lg btn-block">
                <x-icon name="mail" class="h-4 w-4" /> Email me a login code
            </button>
            <p x-show="!email" class="mt-2 text-center text-xs text-ink-400">Enter your email above to use a code.</p>
        </form>

        <p class="mt-8 text-center text-sm text-ink-500 dark:text-ink-400">
            New to DukanIQ?
            <a href="{{ route('register') }}" class="font-semibold text-brand-600 hover:text-brand-700 dark:text-brand-400">Create an account</a>
        </p>
    </div>
</x-guest-layout>
