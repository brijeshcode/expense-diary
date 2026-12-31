<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">{{ __('Accounts') }}</h2></x-slot>

    <div class="py-6 max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-4">
        <x-form-errors />

        <x-card>
            <ul class="divide-y">
                @forelse ($accounts as $account)
                    <li class="flex items-center gap-3 py-3 {{ $account->archived ? 'opacity-50' : '' }}">
                        <x-icon-badge :icon="$account->icon" :color="$account->color" />
                        <a href="{{ route('accounts.edit', $account) }}" class="min-w-0 flex-1">
                            <p class="truncate font-medium text-gray-900">{{ $account->name }}</p>
                            <p class="text-xs text-gray-500">{{ ucfirst($account->type->value) }}@if ($account->archived) · archived @endif</p>
                        </a>
                        <x-money :amount="$account->balance()" />
                    </li>
                @empty
                    <li class="py-3 text-gray-500">No accounts yet.</li>
                @endforelse
            </ul>
        </x-card>

        <a href="{{ route('accounts.create') }}"><x-primary-button type="button">Add account</x-primary-button></a>
    </div>
</x-app-layout>
