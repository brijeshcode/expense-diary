@php $isFamily = $scope === 'family'; @endphp
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800">{{ $isFamily ? $holder->name.' budgets' : __('My budgets') }}</h2>
            <a href="{{ route($isFamily ? 'family.dashboard' : 'dashboard') }}" class="text-sm font-medium text-indigo-600">Back</a>
        </div>
    </x-slot>
    <div class="py-4 max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-4">
        <x-form-errors />
        @if (session('status'))<p class="px-4 text-sm text-green-600 sm:px-0">{{ session('status') }}</p>@endif

        <x-card title="Monthly budget">
            <form method="POST" action="{{ route('budgets.overall') }}" class="flex gap-2">
                @csrf @method('PUT')
                <input type="hidden" name="scope" value="{{ $scope }}">
                <x-text-input name="amount" inputmode="decimal" placeholder="Not set" :value="$overall" class="flex-1" />
                <x-primary-button>Save</x-primary-button>
            </form>
            <p class="mt-2 text-xs text-gray-500">Applies to every month. Leave blank to clear.</p>
        </x-card>

        <x-card title="Category budgets">
            <ul class="divide-y">
                @forelse ($categories as $category)
                    <li class="py-2">
                        <form method="POST" action="{{ route('budgets.category') }}" class="flex items-center gap-2">
                            @csrf @method('PUT')
                            <input type="hidden" name="scope" value="{{ $scope }}">
                            <input type="hidden" name="category_id" value="{{ $category->id }}">
                            <x-icon-badge :icon="$category->icon" :color="$category->color" size="sm" />
                            <span class="flex-1 truncate text-gray-900">{{ $category->name }}</span>
                            <x-text-input name="amount" inputmode="decimal" placeholder="No limit" class="w-28" :value="$category->budget ? \App\Support\Money::toInput($category->budget->amount) : ''" />
                            <x-secondary-button type="submit">Save</x-secondary-button>
                        </form>
                    </li>
                @empty
                    <li class="py-2 text-sm text-gray-500">Add an expense category first.</li>
                @endforelse
            </ul>
        </x-card>
    </div>
</x-app-layout>
