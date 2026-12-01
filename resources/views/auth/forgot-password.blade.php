<x-guest-layout>
    <x-auth-header icon="lock" title="Reset your password"
        subtitle="Enter the email you signed up with and we'll send you a link to choose a new password." />

    @if (session('status'))
        <x-alert>{{ session('status') }}</x-alert>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <x-auth-input name="email" label="Email" icon="mail" type="email" value="{{ old('email') }}" required autofocus
            autocomplete="username" inputmode="email" placeholder="you@example.com" />

        <button type="submit" class="btn btn-primary btn-lg btn-block !mt-6">Send reset link</button>
    </form>

    <p class="mt-8 text-center">
        <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-ink-500 hover:text-ink-900 dark:text-ink-400 dark:hover:text-white">
            <x-icon name="arrow-left" class="h-4 w-4" /> Back to log in
        </a>
    </p>
</x-guest-layout>
