@php
    $isFamily = $scope === 'family';
    $isAll = $period->kind === 'all';
    $keep = $barsRange === '6' ? [] : ['bars' => $barsRange];
@endphp
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="flex items-center gap-2 font-semibold text-xl text-gray-800"><x-icon-badge :icon="$category->icon" :color="$category->color" size="sm" />{{ $category->name }}</h2>
            <a href="{{ $period->kind === 'month' ? route($isFamily ? 'family.dashboard' : 'dashboard', ['month' => $period->from->format('Y-m')]) : route('summary', ['scope' => $scope] + $period->query()) }}" class="text-sm font-medium text-indigo-600">Back</a>
        </div>
    </x-slot>
    <x-period-switcher :period="$period" route="categories.spend" :params="['category' => $category] + $keep" />
    @if ($series)
        <x-card><x-month-bars :series="collect($series)->map(fn ($p) => $p + ['href' => route('categories.spend', ['category' => $category] + $keep + $p['period']->query())])->all()" :range="$isAll ? null : $barsRange" /></x-card>
    @endif
    <x-card>
        <div class="mb-2 flex items-center justify-between">
            <h3 class="text-lg font-medium text-gray-900">@if ($isAll) {{ $category->name }} — <x-money :amount="$total" type="expense" class="!text-lg" /> <span class="font-normal text-gray-500">total{{ $since ? ' since '.$since->format('M Y') : '' }}</span>@else {{ $period->title() }}@endif</h3>
            @unless ($isAll)<x-money :amount="$total" type="expense" />@endunless
        </div>
        @if ($isAll && $monthlyAvg !== null)
            <div class="mb-2 grid grid-cols-2 divide-x rounded-lg bg-gray-50 py-2 text-center">
                <div><p class="text-xs text-gray-500">Avg / month</p><x-money :amount="$monthlyAvg" /></div>
                <div><p class="text-xs text-gray-500">Avg / year</p><x-money :amount="$yearlyAvg" /></div>
            </div>
        @endif
        <div class="-mx-4 divide-y sm:-mx-6">
            @forelse ($transactions as $transaction)
                <x-transaction-row :transaction="$transaction" :show-creator="$isFamily" />
            @empty
                <p class="px-4 py-4 text-center text-sm text-gray-500">No transactions in this period.</p>
            @endforelse
        </div>
        <div class="mt-3">{{ $transactions->links() }}</div>
    </x-card>
</x-app-layout>
