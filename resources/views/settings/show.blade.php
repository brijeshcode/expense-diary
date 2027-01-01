<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Settings') }}</h2>
    </x-slot>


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
                <input type="checkbox" name="accounts_enabled" value="1" class="rounded border-gray-300 text-brand-600" @checked(auth()->user()->accounts_enabled) onchange="this.form.submit()">
                {{ __('Track accounts & balances') }}
            </label>
        </form>
        <p class="mt-2 text-xs text-gray-500">{{ __('Turning this off only hides accounts. Nothing is deleted.') }}</p>
    </x-card>

    <x-card :title="__('Modules')">
        <form method="POST" action="{{ route('settings.modules') }}" class="space-y-2">
            @csrf @method('PATCH')
            @foreach (['income' => 'Income', 'bills' => 'Bills', 'goals' => 'Goals'] as $key => $label)
                <label class="flex items-center gap-2 text-sm text-gray-700">
                    <input type="hidden" name="{{ $key }}_enabled" value="0">
                    <input type="checkbox" name="{{ $key }}_enabled" value="1" class="rounded border-gray-300 text-brand-600" @checked(auth()->user()->{$key.'_enabled'}) onchange="this.form.submit()">
                    {{ __($label) }}
                </label>
            @endforeach
        </form>
        <p class="mt-2 text-xs text-gray-500">{{ __('Turning a module off only hides it. Nothing is deleted.') }}</p>
    </x-card>

    <x-card :title="__('Home page')">
        <form method="POST" action="{{ route('settings.home') }}">
            @csrf @method('PATCH')
            <x-select-input name="home_scope" onchange="this.form.submit()">
                <option value="personal" @selected(auth()->user()->home_scope === 'personal')>{{ __('Personal dashboard') }}</option>
                @if (auth()->user()->household())
                    <option value="family" @selected(auth()->user()->home_scope === 'family')>{{ __('Family dashboard') }}</option>
                @endif
            </x-select-input>
        </form>
        <p class="mt-2 text-xs text-gray-500">{{ __('Where you land after login and from the logo.') }}</p>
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

            <div class="border-t pt-3">
                <x-confirm-delete :action="route('settings.pin.disable')" thing="PIN" :title="__('Disable PIN?')" :message="__('The app will no longer ask for a PIN when you open it. You can set a new one any time.')" :confirm-label="__('Disable PIN')" :open="$errors->has('current')">
                    {{ __('Disable PIN') }}
                    <x-slot name="fields">
                        <x-input-label for="current" :value="__('Current PIN or account password')" />
                        <x-text-input id="current" name="current" type="password" autocomplete="off" class="mt-1 block w-full" />
                        <x-input-error :messages="$errors->get('current')" class="mt-1" />
                    </x-slot>
                </x-confirm-delete>
            </div>
        @endif
    </div>

    <div class="space-y-3 bg-white p-4 shadow sm:rounded-lg sm:p-6" x-data="installApp()" x-show="canInstall || ios" x-cloak>
        <h3 class="text-lg font-medium text-gray-900">{{ __('Install app') }}</h3>
        <x-primary-button type="button" x-show="canInstall" @click="install()">{{ __('Install app') }}</x-primary-button>
        <p x-show="ios && !canInstall" class="text-sm text-gray-600">{{ __('On iPhone: tap Share, then Add to Home Screen.') }}</p>
    </div>

    <div class="bg-white p-4 shadow sm:rounded-lg sm:p-6">
        <h3 class="text-lg font-medium text-gray-900">{{ __('Data') }}</h3>
        <a href="{{ route('import.create') }}" class="mt-2 inline-block text-sm text-brand-600 hover:underline">{{ __('Import transactions (CSV)') }}</a>
        <a href="{{ route('settings.export') }}" class="mt-2 block text-sm text-brand-600 hover:underline">{{ __('Download my data (ZIP of CSVs)') }}</a>
    </div>
</x-app-layout>
