<x-guest-layout :title="__('Log in')" :subtitle="__('Welcome back. Your month is waiting.')">
    <x-auth-session-status class="mb-4 rounded-lg bg-brand-50 px-3 py-2" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" onsubmit="try { sessionStorage.setItem('pin_unlocked', '1'); sessionStorage.setItem('pin_seen', Date.now()) } catch (e) {}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <div>
            <div class="flex items-center justify-between">
                <x-input-label for="password" :value="__('Password')" />
                @if (Route::has('password.request'))
                    <x-auth-link :href="route('password.request')" class="!min-h-0 text-xs">{{ __('Forgot your password?') }}</x-auth-link>
                @endif
            </div>
            <x-password-input id="password" class="mt-1" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        <label for="remember_me" class="inline-flex min-h-[44px] items-center gap-2">
            <input id="remember_me" type="checkbox" class="h-5 w-5 rounded border-gray-300 text-brand-600 shadow-sm focus:ring-brand-500" name="remember">
            <span class="text-sm text-gray-600">{{ __('Remember me') }}</span>
        </label>

        <x-loading-button class="w-full">{{ __('Log in') }}</x-loading-button>
    </form>

    <p class="mt-6 text-center text-sm text-gray-600">{{ __('New here?') }} <x-auth-link :href="route('register')">{{ __('Create your account') }}</x-auth-link></p>
</x-guest-layout>
