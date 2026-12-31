@php
    $isFamily = $scope === 'family';
    $labels = ['overdue' => ['Overdue', 'text-red-600'], 'soon' => ['Due soon', 'text-amber-600'], 'upcoming' => ['Upcoming', 'text-gray-600']];
@endphp
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800">{{ $isFamily ? __('Family bills') : __('My bills') }}</h2>
            <a href="{{ route($isFamily ? 'family.dashboard' : 'dashboard') }}" class="text-sm font-medium text-indigo-600">Back</a>
        </div>
    </x-slot>
    <div class="py-4 max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-4 pb-24">
        <x-form-errors />
        @if (session('status'))<p class="px-4 text-sm text-green-600 sm:px-0">{{ session('status') }}</p>@endif

        @foreach ($labels as $key => [$label, $tone])
            @if (isset($groups[$key]))
                <x-card>
                    <h3 class="mb-2 text-sm font-semibold uppercase tracking-wide {{ $tone }}">{{ $label }}</h3>
                    <ul class="divide-y">
                        @foreach ($groups[$key] as $bill)
                            <li class="py-3">
                                <div class="flex items-center gap-3">
                                    <x-icon-badge :icon="$bill->category->icon" :color="$bill->category->color" size="sm" />
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-gray-900">{{ $bill->name }}</p>
                                        <p class="text-xs {{ $tone }}">{{ $bill->next_due_on->format('d M Y') }} · {{ ucfirst($bill->frequency) }}@if ($bill->end_date) · ends {{ $bill->end_date->format('M Y') }}@endif</p>
                                    </div>
                                    <x-money :amount="$bill->amount" />
                                    <a href="{{ route('bills.edit', $bill) }}" class="text-sm font-medium text-indigo-600">Edit</a>
                                </div>
                                <details class="mt-2">
                                    <summary class="cursor-pointer text-sm font-medium text-indigo-600">Mark paid</summary>
                                    <form method="POST" action="{{ route('bills.pay', $bill) }}" class="mt-2 grid grid-cols-2 gap-2">
                                        @csrf
                                        <x-text-input name="amount" inputmode="decimal" :value="\App\Support\Money::toInput($bill->amount)" aria-label="Amount" />
                                        <x-text-input name="date" type="date" :value="now()->toDateString()" aria-label="Date" />
                                        <x-select-input name="account_id" class="col-span-2" aria-label="Account">
                                            <option value="">No account</option>
                                            @foreach ($accounts as $account)
                                                <option value="{{ $account->id }}" @selected($bill->account_id === $account->id)>{{ $account->name }}</option>
                                            @endforeach
                                        </x-select-input>
                                        <x-primary-button class="col-span-2 justify-center">Confirm payment</x-primary-button>
                                    </form>
                                </details>
                            </li>
                        @endforeach
                    </ul>
                </x-card>
            @endif
        @endforeach

        @if ($groups->isEmpty())
            <x-card><p class="py-4 text-center text-sm text-gray-500">No active bills. Tap + to add one.</p></x-card>
        @endif
    </div>
    <x-fab :href="route('bills.create', ['scope' => $scope])" label="Add bill" />
</x-app-layout>
