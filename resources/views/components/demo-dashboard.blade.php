{{-- Sample "My Money" dashboard (sample rupees, not real data) built from the app's own ring, bars, money and badge components. --}}
@php
    $series = collect([['Aug', 3180000], ['Sep', 3410000], ['Oct', 2960000], ['Nov', 3650000], ['Dec', 3380000], ['Jan', 3124000]])
        ->map(fn ($p) => ['label' => $p[0], 'total' => $p[1], 'href' => null])->all();
    $areas = [
        ['Rent', 'house', '#3c9ad8', 1100000, 35],
        ['Grocery', 'shopping-cart', '#7cb342', 642000, 21],
        ['Bills/Utilities', 'receipt-text', '#ffb300', 318000, 10],
        ['Food & Drinks', 'utensils', '#ff9800', 286000, 9],
    ];
@endphp
<div class="grid min-w-0 gap-3 lg:grid-cols-2 lg:gap-4">
    <div class="min-w-0 space-y-3 lg:space-y-4">
        <x-card class="!shadow-none ring-1 ring-gray-200">
            <div class="flex items-center gap-4">
                <div class="relative">
                    <x-budget-ring :bp="6942" />
                    <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                        <x-money :amount="1376000" count />
                        <span class="text-xs text-gray-500">left</span>
                    </div>
                </div>
                <div class="text-sm text-gray-600">
                    <p>Budget <x-money :amount="4500000" class="!font-medium" /></p>
                    <p>Spent <x-money :amount="3124000" type="expense" class="!font-medium" /></p>
                    <p class="mt-1">11 days left</p>
                </div>
            </div>
        </x-card>
        <div class="grid grid-cols-3 divide-x rounded-lg bg-white py-3 text-center ring-1 ring-gray-200">
            <div><p class="text-xs text-gray-500">Income</p><x-money :amount="6200000" type="income" /></div>
            <div><p class="text-xs text-gray-500">Bills Due</p><x-money :amount="318000" /></div>
            <div><p class="text-xs text-gray-500">Spend</p><x-money :amount="3124000" type="expense" /></div>
        </div>
        <x-card title="Spend trend" class="!shadow-none ring-1 ring-gray-200"><x-month-bars :series="$series" /></x-card>
    </div>
    <div class="min-w-0 space-y-3 lg:space-y-4">
        <x-card title="Top Spend Areas" class="!shadow-none ring-1 ring-gray-200">
            @foreach ($areas as [$name, $icon, $color, $amount, $pct])
                <div class="py-2">
                    <div class="flex items-center gap-3">
                        <x-icon-badge :icon="$icon" :color="$color" size="sm" />
                        <p class="min-w-0 flex-1 truncate text-gray-900">{{ $name }}</p>
                        <div class="text-right"><x-money :amount="$amount" /><p class="text-xs text-gray-500">{{ $pct }}%</p></div>
                    </div>
                    <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-gray-100"><div class="h-full rounded-full" style="width: {{ $pct * 2 }}%; background-color: {{ $color }}"></div></div>
                </div>
            @endforeach
        </x-card>
        <x-card class="!shadow-none ring-1 ring-gray-200">
            <h3 class="mb-2 text-lg font-medium text-gray-900">Latest Transactions</h3>
            <div class="-mx-4 divide-y sm:-mx-6">
                <x-demo-row icon="shopping-cart" color="#7cb342" title="Weekly vegetables" sub="Grocery" :amount="124000" />
                <x-demo-row icon="zap" color="#e0a100" title="Electricity bill" sub="Bills/Utilities" :amount="218000" />
                <x-demo-row icon="indian-rupee" color="#1f9468" title="Salary" sub="Income" :amount="6200000" type="income" />
            </div>
        </x-card>
    </div>
</div>
