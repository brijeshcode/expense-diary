@php
    $isEdit = $account->exists;
    $opening = $account->opening_balance < 0 ? '-'.\App\Support\Money::toInput(-$account->opening_balance) : \App\Support\Money::toInput($account->opening_balance);
@endphp
<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">{{ $isEdit ? __('Edit account') : __('Add account') }}</h2></x-slot>

    <div class="py-6 max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-4">
        <x-card>
            <form method="POST" action="{{ $isEdit ? route('accounts.update', $account) : route('accounts.store') }}" class="space-y-4"
                x-data="{ icon: @js(old('icon', $account->icon)), color: @js(old('color', $account->color)) }">
                @csrf
                @if ($isEdit) @method('PUT') @endif

                <div>
                    <x-input-label for="name" value="Name" />
                    <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $account->name)" required />
                    <x-input-error :messages="$errors->get('name')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="type" value="Type" />
                    <x-select-input id="type" name="type" class="mt-1">
                        @foreach (\App\Enums\AccountType::cases() as $type)
                            <option value="{{ $type->value }}" @selected(old('type', $account->type->value) === $type->value)>{{ ucfirst($type->value) }}</option>
                        @endforeach
                    </x-select-input>
                    <x-input-error :messages="$errors->get('type')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="opening_balance" value="Opening balance" />
                    <x-text-input id="opening_balance" name="opening_balance" inputmode="decimal" class="mt-1 block w-full" :value="old('opening_balance', $opening)" required />
                    <x-input-error :messages="$errors->get('opening_balance')" class="mt-1" />
                </div>
                <div><x-input-label value="Colour" class="mb-2" /><x-color-picker /></div>
                <div><x-input-label value="Icon" class="mb-2" /><x-icon-picker /></div>
                <x-input-error :messages="$errors->get('icon')" /><x-input-error :messages="$errors->get('color')" />
                @if ($isEdit)
                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input type="hidden" name="archived" value="0">
                        <input type="checkbox" name="archived" value="1" class="rounded border-gray-300" @checked(old('archived', $account->archived))> Archived (hidden from new transactions)
                    </label>
                @endif

                <x-primary-button>Save</x-primary-button>
            </form>
        </x-card>

        @if ($isEdit)
            <x-form-errors />
            <x-action-button :action="route('accounts.destroy', $account)" method="DELETE" danger confirm="Delete this account?">Delete account</x-action-button>
        @endif
    </div>
</x-app-layout>
