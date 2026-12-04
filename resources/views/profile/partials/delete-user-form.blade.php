<section class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h3 class="text-sm font-medium text-fg">{{ __('Delete account') }}</h3>
        <p class="mt-1 max-w-md text-sm text-fg-2">
            {{ __('Permanently deletes your account and all its data. Download any reports you want to keep first.') }}
        </p>
    </div>

    <x-danger-button x-data="" x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')" class="flex-shrink-0">
        {{ __('Delete account') }}
    </x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}">
            @csrf
            @method('delete')

            <div class="flex gap-3.5">
                <span class="icon-tile icon-tile-neg h-9 w-9 rounded-full"><x-icon name="warning" class="h-4 w-4" /></span>
                <div>
                    <h2 class="text-[0.9375rem] font-semibold text-fg">{{ __('Delete your account?') }}</h2>
                    <p class="mt-1 text-sm leading-relaxed text-fg-2">
                        {{ __('All of your sales, expenses, stock and udhari records will be permanently deleted. Enter your password to confirm.') }}
                    </p>
                </div>
            </div>

            <div class="mt-5">
                <x-input-label for="password" value="{{ __('Password') }}" class="sr-only" />
                <x-text-input id="password" name="password" type="password" placeholder="{{ __('Password') }}" autocomplete="current-password" />
                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-1.5" />
            </div>

            <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <x-secondary-button x-on:click="$dispatch('close')">{{ __('Cancel') }}</x-secondary-button>
                <x-danger-button>{{ __('Delete account') }}</x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
