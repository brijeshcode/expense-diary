@php $isFamily = $scope === 'family'; @endphp
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800">Top Spend Areas</h2>
            <a href="{{ route($isFamily ? 'family.dashboard' : 'dashboard', ['month' => $month->format('Y-m')]) }}" class="text-sm font-medium text-indigo-600">Back</a>
        </div>
    </x-slot>
    <div class="py-4 max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-3">
        <x-month-switcher :month="$month" route="dashboard.areas" :params="['scope' => $scope]" />
        <x-card>
            <div class="divide-y">
                @forelse ($areas as $area)
                    <x-area-row :area="$area" :params="['month' => $month->format('Y-m')]" />
                @empty
                    <p class="py-4 text-center text-sm text-gray-500">No spending this month.</p>
                @endforelse
            </div>
        </x-card>
    </div>
</x-app-layout>
