@php $isFamily = $scope === 'family'; @endphp
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800">{{ $isFamily ? __('Family goals') : __('My goals') }}</h2>
            <a href="{{ route($isFamily ? 'family.dashboard' : 'dashboard') }}" class="text-sm font-medium text-brand-600">Back</a>
        </div>
    </x-slot>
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
    <x-fab :href="route('goals.create', ['scope' => $scope])" label="Add goal" />
</x-app-layout>
