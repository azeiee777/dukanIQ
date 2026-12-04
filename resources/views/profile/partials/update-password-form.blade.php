<section>
    <form method="post" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        @method('put')

        <div class="sm:max-w-sm">
            <x-input-label for="update_password_current_password" :value="__('Current password')" />
            <x-text-input id="update_password_current_password" name="current_password" type="password" autocomplete="current-password" />
            <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-1.5" />
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <x-input-label for="update_password_password" :value="__('New password')" />
                <x-text-input id="update_password_password" name="password" type="password" autocomplete="new-password" />
                <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-1.5" />
            </div>
            <div>
                <x-input-label for="update_password_password_confirmation" :value="__('Confirm new password')" />
                <x-text-input id="update_password_password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" />
                <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-1.5" />
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-line pt-4">
            @if (session('status') === 'password-updated')
                <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 2500)"
                    class="flex items-center gap-1 text-sm font-medium text-pos"><x-icon name="check" class="h-4 w-4" stroke="2.2" /> {{ __('Password updated') }}</p>
            @endif
            <x-primary-button>{{ __('Update password') }}</x-primary-button>
        </div>
    </form>
</section>
