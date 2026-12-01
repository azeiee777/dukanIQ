<x-guest-layout>
    <x-auth-header title="Create your account" subtitle="Set up your shop in under two minutes. We'll verify your email with a code." />

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <x-auth-input name="name" label="Your name" icon="user" value="{{ old('name') }}" required autofocus
            autocomplete="name" placeholder="e.g. Ravi Kumar" />

        <x-auth-input name="email" label="Email" icon="mail" type="email" value="{{ old('email') }}" required
            autocomplete="username" inputmode="email" placeholder="you@example.com" />

        <x-auth-input name="password" label="Password" icon="lock" :reveal="true" required
            autocomplete="new-password" placeholder="At least 8 characters" />

        <x-auth-input name="password_confirmation" label="Confirm password" icon="shield" :reveal="true" required
            autocomplete="new-password" placeholder="Type it again" />

        <button type="submit" class="btn btn-primary btn-lg btn-block !mt-6">Create account</button>
    </form>

    <p class="mt-8 text-center text-sm text-ink-500 dark:text-ink-400">
        Already have an account?
        <a href="{{ route('login') }}" class="font-semibold text-brand-600 hover:text-brand-700 dark:text-brand-400">Log in</a>
    </p>
</x-guest-layout>
