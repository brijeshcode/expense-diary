<section class="space-y-6">
    <header>
        <h2 class="text-lg font-medium text-gray-900">{{ __('Delete Account') }}</h2>
        <p class="mt-1 text-sm text-gray-600">
            {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Before deleting your account, please download any data or information that you wish to retain.') }}
        </p>
    </header>

    <x-confirm-delete :action="route('profile.destroy')" thing="Your account" extra="All your accounts, transactions, categories, budgets, bills and goals are deleted. Enter your password to confirm." :open="$errors->userDeletion->isNotEmpty()">
        {{ __('Delete Account') }}
        <x-slot name="fields">
            <x-input-label for="password" value="{{ __('Password') }}" class="sr-only" />
            <x-text-input id="password" name="password" type="password" class="mt-1 block w-full" placeholder="{{ __('Password') }}" autocomplete="current-password" />
            <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
        </x-slot>
    </x-confirm-delete>
</section>
