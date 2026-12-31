@php
    $isFamily = $scope === 'family';
    $listRoute = $isFamily ? 'transactions.family' : 'transactions.index';
    $days = $transactions->groupBy(fn ($t) => $t->date->toDateString());
@endphp
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800">{{ $isFamily ? $household->name : __('My Money') }}</h2>
            @if ($isFamily)
                <a href="{{ route('household.index') }}" class="text-sm font-medium text-indigo-600">Manage group</a>
            @endif
        </div>
    </x-slot>

    <div class="py-4 max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-3 pb-24">
        <x-month-switcher :month="$month" :route="$listRoute" />

        <div class="grid grid-cols-3 divide-x bg-white py-3 text-center shadow-sm sm:rounded-lg">
            <div><p class="text-xs text-gray-500">Income</p><x-money :amount="$income" type="income" /></div>
            <div><p class="text-xs text-gray-500">Expense</p><x-money :amount="$expense" type="expense" /></div>
            <div><p class="text-xs text-gray-500">Balance</p><x-money :amount="$income - $expense" /></div>
        </div>

        @unless ($isFamily)
            <x-card title="Accounts">
                <ul class="divide-y">
                    @forelse ($accounts as $account)
                        <li class="flex items-center gap-3 py-2">
                            <x-icon-badge :icon="$account->icon" :color="$account->color" size="sm" />
                            <span class="flex-1 truncate text-gray-900">{{ $account->name }}</span>
                            <x-money :amount="$account->balance()" />
                        </li>
                    @empty
                        <li class="py-2 text-sm text-gray-500">Add an account to start tracking.</li>
                    @endforelse
                </ul>
                <a href="{{ route('accounts.index') }}" class="mt-2 inline-block text-sm font-medium text-indigo-600">Manage accounts</a>
            </x-card>
        @endunless

        @forelse ($days as $date => $items)
            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                <p class="bg-gray-50 px-4 py-1.5 text-xs font-semibold uppercase tracking-wide text-gray-500">{{ \Illuminate\Support\Carbon::parse($date)->format('D, j M') }}</p>
                <div class="divide-y">
                    @foreach ($items as $transaction)
                        <x-transaction-row :transaction="$transaction" :show-creator="$isFamily" />
                    @endforeach
                </div>
            </div>
        @empty
            <p class="py-8 text-center text-gray-500">No transactions this month.</p>
        @endforelse
    </div>

    <x-fab :href="route('transactions.create', ['scope' => $scope])" label="Add transaction" />
</x-app-layout>
