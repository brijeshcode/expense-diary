@php $isFamily = $scope === 'family'; @endphp
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="flex items-center gap-2 font-semibold text-xl text-gray-800"><x-icon-badge :icon="$category->icon" :color="$category->color" size="sm" />{{ $category->name }}</h2>
            <a href="{{ route($isFamily ? 'family.dashboard' : 'dashboard', ['month' => $month->format('Y-m')]) }}" class="text-sm font-medium text-indigo-600">Back</a>
        </div>
    </x-slot>
    <div class="py-4 max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-3">
        <x-month-switcher :month="$month" route="categories.spend" :params="['category' => $category]" />
        <x-card><x-month-bars :series="$series" /></x-card>
        <x-card>
            <div class="mb-2 flex items-center justify-between">
                <h3 class="text-lg font-medium text-gray-900">{{ $month->format('F Y') }}</h3>
                <x-money :amount="$total" type="expense" />
            </div>
            <div class="-mx-4 divide-y sm:-mx-6">
                @forelse ($transactions as $transaction)
                    <x-transaction-row :transaction="$transaction" :show-creator="$isFamily" />
                @empty
                    <p class="px-4 py-4 text-center text-sm text-gray-500">No transactions this month.</p>
                @endforelse
            </div>
        </x-card>
    </div>
</x-app-layout>
