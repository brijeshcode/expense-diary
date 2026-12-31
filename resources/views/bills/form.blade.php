@php $isEdit = $bill->exists; @endphp
<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">{{ $isEdit ? __('Edit bill') : __('Add bill') }}</h2></x-slot>
    <div class="py-4 max-w-xl mx-auto sm:px-6 lg:px-8 space-y-4">
        <x-card>
            <form method="POST" action="{{ $isEdit ? route('bills.update', $bill) : route('bills.store') }}" class="space-y-4" x-data="{ frequency: @js(old('frequency', $bill->frequency)) }">
                @csrf
                @if ($isEdit) @method('PUT') @endif
                <input type="hidden" name="scope" value="{{ $scope }}">
                <x-form-errors />

                <div>
                    <x-input-label for="name" value="Name" />
                    <x-text-input id="name" name="name" class="mt-1 block w-full" maxlength="120" :value="old('name', $bill->name)" required />
                </div>
                <div>
                    <x-input-label for="amount" value="Amount (₹)" />
                    <x-text-input id="amount" name="amount" inputmode="decimal" class="mt-1 block w-full" :value="old('amount', $isEdit ? \App\Support\Money::toInput($bill->amount) : '')" required />
                </div>
                <div>
                    <x-input-label for="category_id" value="Category" />
                    <x-select-input id="category_id" name="category_id" class="mt-1" required>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((int) old('category_id', $bill->category_id) === $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </x-select-input>
                </div>
                @if ($scope === 'personal')
                    <div>
                        <x-input-label for="account_id" value="Account (optional)" />
                        <x-select-input id="account_id" name="account_id" class="mt-1">
                            <option value="">No account</option>
                            @foreach ($accounts as $account)
                                <option value="{{ $account->id }}" @selected((int) old('account_id', $bill->account_id) === $account->id)>{{ $account->name }}</option>
                            @endforeach
                        </x-select-input>
                    </div>
                @else
                    <p class="text-xs text-gray-500">Whoever pays picks their own account when marking it paid.</p>
                @endif
                <div>
                    <x-input-label for="frequency" value="Repeats" />
                    <x-select-input id="frequency" name="frequency" class="mt-1" x-model="frequency">
                        @foreach (['monthly' => 'Monthly', 'quarterly' => 'Quarterly', 'yearly' => 'Yearly', 'once' => 'Once'] as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </x-select-input>
                </div>
                <div>
                    <x-input-label for="start_date" value="First due date" />
                    <x-text-input id="start_date" name="start_date" type="date" class="mt-1 block w-full" :value="old('start_date', $bill->start_date->format('Y-m-d'))" required />
                </div>
                <div x-show="frequency !== 'once'">
                    <x-input-label for="end_date" value="Last due date (EMI end, optional)" />
                    <x-text-input id="end_date" name="end_date" type="date" class="mt-1 block w-full" :value="old('end_date', $bill->end_date?->format('Y-m-d'))" />
                </div>
                <div>
                    <x-input-label for="note" value="Note" />
                    <x-text-input id="note" name="note" class="mt-1 block w-full" maxlength="255" :value="old('note', $bill->note)" />
                </div>
                <x-primary-button class="w-full justify-center py-3">Save</x-primary-button>
            </form>
        </x-card>
        @if ($isEdit)
            <x-action-button :action="route('bills.destroy', $bill)" method="DELETE" danger confirm="Delete this bill?">Delete bill</x-action-button>
        @endif
    </div>
</x-app-layout>
