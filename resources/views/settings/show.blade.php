<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Settings') }}</h2>
    </x-slot>

    @if (session('status'))
        <div class="rounded-md bg-green-50 px-4 py-2 text-sm text-green-700 sm:rounded-lg">{{ session('status') }}</div>
    @endif

    <x-card :title="__('Appearance')">
        <x-input-label for="theme" :value="__('Theme')" />
        <x-select-input id="theme" class="mt-1" x-data x-init="$el.value = getTheme()" onchange="setTheme(this.value, this)">
            <option value="light">{{ __('Light') }}</option>
            <option value="dark">{{ __('Dark') }}</option>
            <option value="system">{{ __('System') }}</option>
        </x-select-input>
    </x-card>

    <x-card :title="__('Accounts')">
        <form method="POST" action="{{ route('settings.accounts') }}">
            @csrf @method('PATCH')
            <label class="flex items-center gap-2 text-sm text-gray-700">
                <input type="hidden" name="accounts_enabled" value="0">
                <input type="checkbox" name="accounts_enabled" value="1" class="rounded border-gray-300 text-indigo-600" @checked(auth()->user()->accounts_enabled) onchange="this.form.submit()">
                {{ __('Track accounts & balances') }}
            </label>
        </form>
        <p class="mt-2 text-xs text-gray-500">{{ __('Turning this off only hides accounts. Nothing is deleted.') }}</p>
    </x-card>

    <div class="space-y-4 bg-white p-4 shadow sm:rounded-lg sm:p-6">
        <h3 class="text-lg font-medium text-gray-900">{{ __('PIN lock') }}</h3>
        <p class="text-sm text-gray-600">{{ __('Ask for a 4-digit PIN when you reopen the app after a while.') }}</p>

        @if (! $hasPin)
            <form method="POST" action="{{ route('settings.pin.enable') }}" class="space-y-3">
                @csrf
                @include('settings._pin-fields', ['label' => __('New PIN')])
                <x-primary-button>{{ __('Enable PIN') }}</x-primary-button>
            </form>
        @else
            <form method="POST" action="{{ route('settings.pin.timeout') }}" class="flex items-end gap-2">
                @csrf @method('PATCH')
                <div class="flex-1">
                    <x-input-label for="timeout_only" :value="__('Lock after')" />
                    <select id="timeout_only" name="timeout" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                        @foreach ($timeouts as $min => $label)
                            <option value="{{ $min }}" @selected(auth()->user()->pin_timeout_minutes === $min)>{{ __($label) }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('timeout')" class="mt-1" />
                </div>
                <x-secondary-button type="submit">{{ __('Save') }}</x-secondary-button>
            </form>

            <details class="border-t pt-3" @if ($errors->has('current_pin') || $errors->has('pin')) open @endif>
                <summary class="cursor-pointer text-sm font-medium text-gray-700">{{ __('Change PIN') }}</summary>
                <form method="POST" action="{{ route('settings.pin.change') }}" class="mt-3 space-y-3">
                    @csrf @method('PUT')
                    <div>
                        <x-input-label for="current_pin" :value="__('Current PIN')" />
                        <x-text-input id="current_pin" name="current_pin" type="password" inputmode="numeric" maxlength="4" autocomplete="off" class="mt-1 block w-full" />
                        <x-input-error :messages="$errors->get('current_pin')" class="mt-1" />
                    </div>
                    @include('settings._pin-fields', ['label' => __('New PIN')])
                    <x-primary-button>{{ __('Change PIN') }}</x-primary-button>
                </form>
            </details>

            <details class="border-t pt-3" @if ($errors->has('current')) open @endif>
                <summary class="cursor-pointer text-sm font-medium text-red-600">{{ __('Disable PIN') }}</summary>
                <form method="POST" action="{{ route('settings.pin.disable') }}" class="mt-3 space-y-3">
                    @csrf @method('DELETE')
                    <div>
                        <x-input-label for="current" :value="__('Current PIN or account password')" />
                        <x-text-input id="current" name="current" type="password" autocomplete="off" class="mt-1 block w-full" />
                        <x-input-error :messages="$errors->get('current')" class="mt-1" />
                    </div>
                    <x-danger-button>{{ __('Disable PIN') }}</x-danger-button>
                </form>
            </details>
        @endif
    </div>

    <div class="space-y-3 bg-white p-4 shadow sm:rounded-lg sm:p-6" x-data="installApp()" x-show="canInstall || ios" x-cloak>
        <h3 class="text-lg font-medium text-gray-900">{{ __('Install app') }}</h3>
        <x-primary-button type="button" x-show="canInstall" @click="install()">{{ __('Install app') }}</x-primary-button>
        <p x-show="ios && !canInstall" class="text-sm text-gray-600">{{ __('On iPhone: tap Share, then Add to Home Screen.') }}</p>
    </div>

    <div class="bg-white p-4 shadow sm:rounded-lg sm:p-6">
        <h3 class="text-lg font-medium text-gray-900">{{ __('Data') }}</h3>
        <a href="{{ route('import.create') }}" class="mt-2 inline-block text-sm text-indigo-600 hover:underline">{{ __('Import transactions (CSV)') }}</a>
        <a href="{{ route('settings.export') }}" class="mt-2 block text-sm text-indigo-600 hover:underline">{{ __('Download my data (ZIP of CSVs)') }}</a>
    </div>
</x-app-layout>
