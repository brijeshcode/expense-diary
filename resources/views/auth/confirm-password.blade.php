<x-guest-layout :title="__('Confirm your password')" :subtitle="__('This is a secure area. Confirm your password to continue.')">
    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="password" :value="__('Password')" />
            <x-password-input id="password" class="mt-1" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        <x-loading-button class="w-full">{{ __('Confirm') }}</x-loading-button>
    </form>
</x-guest-layout>
