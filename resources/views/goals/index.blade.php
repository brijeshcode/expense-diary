@php $isFamily = $scope === 'family'; @endphp
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800">{{ $isFamily ? __('Family goals') : __('My goals') }}</h2>
            <a href="{{ route($isFamily ? 'family.dashboard' : 'dashboard') }}" class="text-sm font-medium text-indigo-600">Back</a>
        </div>
    </x-slot>
    <div class="py-4 max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-4 pb-24">
        @if (session('status'))<p class="px-4 text-sm text-green-600 sm:px-0">{{ session('status') }}</p>@endif
        <x-card>
            <div class="divide-y">
                @forelse ($goals as $goal)
                    <x-goal-row :goal="$goal" />
                @empty
                    <p class="py-4 text-center text-sm text-gray-500">No goals yet. Tap + to add one.</p>
                @endforelse
            </div>
        </x-card>
        @if ($archived->isNotEmpty())
            <x-card title="Archived">
                <div class="divide-y">@foreach ($archived as $goal)<x-goal-row :goal="$goal" />@endforeach</div>
            </x-card>
        @endif
    </div>
    <x-fab :href="route('goals.create', ['scope' => $scope])" label="Add goal" />
</x-app-layout>
