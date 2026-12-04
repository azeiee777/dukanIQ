<x-guest-layout>
    <x-auth-header icon="mail" title="Check your inbox"
        subtitle="Before getting started, please verify your email using the link we just sent. Didn't get it? We'll send another." />

    @if (session('status') == 'verification-link-sent')
        <x-alert>A new verification link has been sent to the email address you registered with.</x-alert>
    @endif

    <div class="space-y-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="btn btn-primary btn-lg btn-block">Resend verification email</button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-tertiary btn-block">Log out</button>
        </form>
    </div>
</x-guest-layout>
