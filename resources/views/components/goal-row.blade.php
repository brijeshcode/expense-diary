{{-- Goal with saved/progress/perMonth attached by ListGoals. --}}
@props(['goal'])
<a href="{{ route('goals.show', $goal) }}" class="flex items-center gap-3 py-3">
    <x-icon-badge :icon="$goal->icon" :color="$goal->color" />
    <div class="min-w-0 flex-1">
        <div class="flex justify-between gap-2">
            <span class="truncate text-gray-900">{{ $goal->name }}</span>
            <span class="text-xs text-gray-500">{{ intdiv($goal->bp, 100) }}%</span>
        </div>
        <div class="mt-1 h-2 overflow-hidden rounded-full bg-gray-100"><div class="h-full rounded-full" style="width: {{ $goal->bp / 100 }}%; background-color: {{ $goal->color }}"></div></div>
        <p class="mt-1 text-xs text-gray-500">{{ \App\Support\Money::whole($goal->savedAmount) }} of {{ \App\Support\Money::whole($goal->target_amount) }}@if ($goal->perMonth) · {{ \App\Support\Money::whole($goal->perMonth) }}/month needed @endif</p>
    </div>
</a>
