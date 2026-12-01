<x-guest-layout>
    <x-auth-header icon="lock" title="Choose a new password" subtitle="Pick something long and hard to guess." />

    <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <x-auth-input name="email" label="Email" icon="mail" type="email" value="{{ old('email', $request->email) }}"
            required autofocus autocomplete="username" />

        <x-auth-input name="password" label="New password" icon="lock" :reveal="true" required autocomplete="new-password" />

        <x-auth-input name="password_confirmation" label="Confirm password" icon="shield" :reveal="true" required
            autocomplete="new-password" />

        <button type="submit" class="btn btn-primary btn-lg btn-block !mt-6">Reset password</button>
    </form>
</x-guest-layout>
