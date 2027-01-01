@php
    $isFamily = $scope === 'family';
    $listRoute = $isFamily ? 'transactions.family' : 'transactions.index';
    $keep = ['scope' => $scope] + ($barsRange === '6' ? [] : ['bars' => $barsRange]);
    $views = ['weekly' => 'Weekly', 'monthly' => 'Monthly', 'yearly' => 'Yearly'];
    $current = $period->query()['view'];
    $years = range(max($firstYear, 1900), max(now()->year, $period->from->year));
    $fyStart = now()->month >= 4 ? now()->year : now()->year - 1;
    $fyYears = range(max($firstYear - 1, 1900), max($fyStart, $period->from->year));
    $bars = collect($series)->map(fn ($p) => $p + ['href' => route('summary', $keep + $p['period']->query())])->all();
@endphp
<x-app-layout wide>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800">{{ __('Summary') }}@if ($isFamily) · Family @endif</h2>
            <a href="{{ route($isFamily ? 'family.dashboard' : 'dashboard') }}" class="text-sm font-medium text-brand-600">Back</a>
        </div>
    </x-slot>

    <div x-data="{ sheet: false, tab: null }" @keydown.escape.window="sheet = false" class="space-y-3">
        @if ($inHousehold)
            <div id="scope-toggle" class="px-4 sm:px-0" x-data="{ scope: '{{ $scope }}' }"
                x-init="$watch('scope', v => { const u = new URL(location.href); u.searchParams.set('scope', v); location.href = u; })">
                <x-segmented name="scope_toggle" :options="['personal' => 'Personal', 'family' => 'Family']" model="scope" />
            </div>
        @endif

        <div class="flex items-center gap-2 px-4 sm:px-0">
            <form method="GET" action="{{ route('summary') }}" class="flex-1">
                <input type="hidden" name="scope" value="{{ $scope }}">
                <x-select-input name="view" onchange="this.form.submit()" aria-label="View">
                    @unless (isset($views[$current]))<option value="{{ $current }}" selected>{{ $period->title() }}</option>@endunless
                    @foreach ($views as $value => $label)
                        <option value="{{ $value }}" @selected($value === $current)>{{ $label }}</option>
                    @endforeach
                </x-select-input>
            </form>
            <a href="{{ route('summary', $keep + ['view' => 'all']) }}" @class(['inline-flex items-center rounded-md border px-3 py-2 text-sm font-medium shadow-sm', 'border-brand-600 bg-brand-600 text-white' => $period->kind === 'all', 'border-gray-300 bg-white text-gray-700' => $period->kind !== 'all'])>All time</a>
            <button type="button" @click="sheet = true" class="inline-flex items-center gap-1 rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 shadow-sm">
                @svg('lucide-calendar-range', 'h-4 w-4') Period
            </button>
        </div>

        <x-period-switcher :period="$period" route="summary" :params="$keep" />

        <div class="grid {{ auth()->user()->income_enabled ? 'grid-cols-3' : 'grid-cols-1' }} divide-x bg-white py-3 text-center shadow-sm sm:rounded-lg">
            @if (auth()->user()->income_enabled)<div><p class="text-xs text-gray-500">Income</p><x-money :amount="$income" type="income" /></div>@endif
            <div><p class="text-xs text-gray-500">Expense</p><x-money :amount="$spent" type="expense" /></div>
            @if (auth()->user()->income_enabled)<div><p class="text-xs text-gray-500">Balance</p><x-money :amount="$income - $spent" /></div>@endif
        </div>
        @if ($period->kind === 'all')
            <p class="px-4 text-center text-sm text-gray-500 sm:px-0">{{ number_format($count) }} {{ Str::plural('transaction', $count) }}@if ($since) · Since {{ $since->format('M Y') }}@endif</p>
        @endif

        <div class="space-y-3 lg:grid lg:grid-cols-2 lg:items-start lg:gap-6 lg:space-y-0">
        <div class="space-y-3">
        @if ($bars)
            <x-card><x-month-bars :series="$bars" :range="$barsRange" /></x-card>
        @endif

        <x-card>
            <div class="mb-2 flex items-center justify-between">
                <h3 class="text-lg font-medium text-gray-900">Transactions</h3>
                <a href="{{ route($listRoute, $period->query()) }}" class="text-sm font-medium text-brand-600">See all</a>
            </div>
            <div class="-mx-4 divide-y sm:-mx-6">
                @forelse ($latest as $transaction)
                    <x-transaction-row :transaction="$transaction" :show-creator="$isFamily" />
                @empty
                    <p class="px-4 py-4 text-center text-sm text-gray-500">No transactions in this period.</p>
                @endforelse
            </div>
        </x-card>

        </div>

        <x-card><x-spend-heatmap :days="$days" :heat="$heat" :years="array_map('strval', $heatYears)" :list-route="$listRoute" /></x-card>

        <x-card>
            <h3 class="mb-3 text-lg font-medium text-gray-900">{{ $period->kind === 'all' ? 'Spend by category' : 'Top Spend Areas' }}</h3>
            @if ($areas)
                <div class="flex justify-center">
                    <x-donut :slices="collect($areas)->map(fn ($a) => ['bp' => $a['bp'], 'color' => $a['category']->color])->all()">
                        <span class="text-xs text-gray-500">Total</span>
                        <x-money :amount="$spent" />
                    </x-donut>
                </div>
                <div class="mt-3 divide-y">
                    @foreach ($areas as $area)
                        <x-area-row :area="$area" :params="$period->query()" :vs="$period->previousName()" :all-time="$period->kind === 'all'" />
                    @endforeach
                </div>
            @else
                <p class="py-4 text-center text-sm text-gray-500">No spending in this period.</p>
            @endif
        </x-card>
        </div>

        <div x-show="sheet" x-cloak x-transition.opacity.duration.200ms class="fixed inset-0 z-50 flex items-end justify-center bg-gray-900/50" @click.self="sheet = false">
            <div x-show="sheet" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-y-0" x-transition:leave-end="translate-y-full" class="max-h-[85vh] w-full max-w-md overflow-y-auto rounded-t-2xl bg-white p-4 shadow-xl">
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="text-lg font-medium text-gray-900">Select period</h3>
                    <button type="button" @click="sheet = false" aria-label="Close">@svg('lucide-x', 'h-5 w-5 text-gray-500')</button>
                </div>
                <div class="divide-y">
                    <div class="py-2">
                        <button type="button" @click="tab = tab === 'range' ? null : 'range'" class="w-full py-2.5 text-left font-medium text-gray-900">Date Range</button>
                        <form x-show="tab === 'range'" x-cloak method="GET" action="{{ route('summary') }}" class="mt-2 grid grid-cols-2 gap-2">
                            <input type="hidden" name="scope" value="{{ $scope }}">
                            <x-text-input type="date" name="from" required :value="$period->from->toDateString()" />
                            <x-text-input type="date" name="to" required :value="$period->to->toDateString()" />
                            <x-primary-button class="col-span-2 justify-center">Apply</x-primary-button>
                        </form>
                    </div>
                    <div class="py-2">
                        <button type="button" @click="tab = tab === 'year' ? null : 'year'" class="w-full py-2.5 text-left font-medium text-gray-900">Calendar Year</button>
                        <form x-show="tab === 'year'" x-cloak method="GET" action="{{ route('summary') }}" class="mt-2 flex gap-2">
                            <input type="hidden" name="scope" value="{{ $scope }}"><input type="hidden" name="view" value="yearly">
                            <x-select-input name="period">@foreach (array_reverse($years) as $y)<option value="{{ $y }}" @selected($period->kind === 'year' && $period->from->year === $y)>{{ $y }}</option>@endforeach</x-select-input>
                            <x-primary-button>Go</x-primary-button>
                        </form>
                    </div>
                    <div class="py-2">
                        <button type="button" @click="tab = tab === 'fy' ? null : 'fy'" class="w-full py-2.5 text-left font-medium text-gray-900">Financial Year</button>
                        <form x-show="tab === 'fy'" x-cloak method="GET" action="{{ route('summary') }}" class="mt-2 flex gap-2">
                            <input type="hidden" name="scope" value="{{ $scope }}"><input type="hidden" name="view" value="fy">
                            <x-select-input name="period">@foreach (array_reverse($fyYears) as $y)<option value="{{ $y }}" @selected($period->kind === 'fy' && $period->from->year === $y)>Apr {{ substr($y, 2) }} - Mar {{ substr($y + 1, 2) }}</option>@endforeach</x-select-input>
                            <x-primary-button>Go</x-primary-button>
                        </form>
                    </div>
                    <div class="py-2"><a href="{{ route('summary', $keep + ['view' => 'all']) }}" class="block py-2.5 font-medium text-gray-900">All Transactions</a></div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
