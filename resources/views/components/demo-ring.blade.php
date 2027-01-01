{{-- Small product fragment: budget ring and three rows (sample data). --}}
<x-card class="!shadow-lg ring-1 ring-gray-200 sm:!rounded-2xl">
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
        </div>
    </div>
    <div class="-mx-4 mt-3 divide-y border-t sm:-mx-6">
        <x-demo-row icon="shopping-cart" color="#7cb342" title="Weekly vegetables" sub="Grocery" :amount="124000" />
        <x-demo-row icon="coffee" color="#c0604a" title="Coffee with Neha" sub="Coffee" :amount="24000" />
        <x-demo-row icon="zap" color="#e0a100" title="Electricity bill" sub="Bills/Utilities" :amount="218000" />
    </div>
</x-card>
