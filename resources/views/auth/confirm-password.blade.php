<x-guest-layout>
    <x-auth-header icon="shield" title="Confirm it's you"
        subtitle="This is a secure area. Please enter your password to continue." />

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf

        <x-auth-input name="password" label="Password" icon="lock" :reveal="true" required autofocus
            autocomplete="current-password" />

        <button type="submit" class="btn btn-primary btn-lg btn-block !mt-6">Confirm</button>
    </form>
</x-guest-layout>
