<x-guest-layout :title="__('Reset your password')" :subtitle="__('Enter your email and we will send you a link to choose a new password.')">
    <x-auth-session-status class="mb-4 rounded-lg bg-brand-50 px-3 py-2" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <x-loading-button class="w-full">{{ __('Email Password Reset Link') }}</x-loading-button>
    </form>

    <p class="mt-6 text-center text-sm"><x-auth-link :href="route('login')">{{ __('Back to log in') }}</x-auth-link></p>
</x-guest-layout>
