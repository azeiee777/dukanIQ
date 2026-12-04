<section>
    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="space-y-4">
        @csrf
        @method('patch')

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <x-input-label for="name" :value="__('Name')" />
                <x-text-input id="name" name="name" type="text" :value="old('name', $user->name)" required autocomplete="name" />
                <x-input-error class="mt-1.5" :messages="$errors->get('name')" />
            </div>

            <div>
                <x-input-label for="email" :value="__('Email')" />
                <x-text-input id="email" name="email" type="email" :value="old('email', $user->email)" required autocomplete="username" />
                <x-input-error class="mt-1.5" :messages="$errors->get('email')" />
            </div>
        </div>

        @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
            <div class="alert alert-info">
                <x-icon name="info" class="mt-0.5 h-4 w-4" />
                <div>
                    {{ __('Your email address is unverified.') }}
                    <button form="send-verification" class="font-medium text-brand-fg hover:underline">{{ __('Re-send the verification email.') }}</button>
                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-1 font-medium text-pos">{{ __('A new verification link has been sent to your email address.') }}</p>
                    @endif
                </div>
            </div>
        @endif

        <div class="flex items-center justify-end gap-3 border-t border-line pt-4">
            @if (session('status') === 'profile-updated')
                <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 2500)"
                    class="flex items-center gap-1 text-sm font-medium text-pos"><x-icon name="check" class="h-4 w-4" stroke="2.2" /> {{ __('Saved') }}</p>
            @endif
            <x-primary-button>{{ __('Save changes') }}</x-primary-button>
        </div>
    </form>
</section>
