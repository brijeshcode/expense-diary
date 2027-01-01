{{-- One Top Spend Areas row; links to the category drilldown. $area comes from SpendAreas; $params is the period query ('month' or Period::query()). --}}
@props(['area', 'params', 'vs' => 'last month', 'allTime' => false])
@php $c = $area['category']; @endphp
<a href="{{ route('categories.spend', ['category' => $c] + $params) }}" class="block py-2">
    <div class="flex items-center gap-3">
        <x-icon-badge :icon="$c->icon" :color="$c->color" size="sm" />
        <div class="min-w-0 flex-1">
            <p class="truncate text-gray-900">{{ $c->name }}</p>
            @if ($allTime)
                <p class="text-xs text-gray-500">Total spent on {{ $c->name }} till today</p>
            @elseif ($area['moreThanLast'])
                <p class="text-xs text-red-600">{{ \App\Support\Money::format($area['moreThanLast']) }} more than {{ $vs }}</p>
            @endif
        </div>
        <div class="text-right">
            <x-money :amount="$area['amount']" />
            <p class="text-xs text-gray-500">{{ $area['percent'] }}%</p>
        </div>
    </div>
    <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-gray-100"><div class="h-full rounded-full" style="width: {{ max(1, intdiv($area['bp'], 100)) }}%; background-color: {{ $c->color }}"></div></div>
</a>
