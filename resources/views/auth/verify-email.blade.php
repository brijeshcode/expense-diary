<x-guest-layout :title="__('Verify your email')" subtitle="Check your inbox for the link we just sent. If it did not arrive, we can send another.">
    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 rounded-lg bg-brand-50 px-3 py-2 text-sm font-medium text-green-700">
            {{ __('A new verification link has been sent to the email address you provided during registration.') }}
        </div>
    @endif

    <div class="flex flex-col gap-2">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-loading-button class="w-full">{{ __('Resend Verification Email') }}</x-loading-button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="text-center">
            @csrf
            <button type="submit" class="inline-flex min-h-[44px] items-center rounded-lg text-sm font-medium text-brand-700 hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">{{ __('Log Out') }}</button>
        </form>
    </div>
</x-guest-layout>
