@php
    $isFamily = $scope === 'family';
    $dash = $isFamily ? 'family.dashboard' : 'dashboard';
    $listRoute = $isFamily ? 'transactions.family' : 'transactions.index';
    $m = $month->format('Y-m');
    $keep = $barsRange === '6' ? [] : ['bars' => $barsRange];
    $bars = collect($series)->map(fn ($p) => $p + ['href' => route($dash, $keep + ['month' => $p['period']->from->format('Y-m')]), 'active' => $p['period']->from->format('Y-m') === $m])->all();
    $swipeTo = route($isFamily ? 'dashboard' : 'family.dashboard', ['month' => $m] + $keep);
@endphp
<x-app-layout wide>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800">{{ $isFamily ? $household->name : __('My Money') }}</h2>
            <div class="flex gap-4 text-sm font-medium text-brand-600">
                <a href="{{ route('summary', ['scope' => $scope]) }}">Summary</a>
                <a href="{{ route('budgets.index', ['scope' => $scope]) }}">Budgets</a>
                @if (auth()->user()->goals_enabled)<a href="{{ route('goals.index', ['scope' => $scope]) }}">Goals</a>@endif
                @if ($isFamily)<a href="{{ route('household.index') }}">Manage group</a>@endif
            </div>
        </div>
    </x-slot>

    <div class="space-y-3" @if ($hasHousehold) x-data="{ ...swipe(() => go(@js($isFamily ? null : $swipeTo)), () => go(@js($isFamily ? $swipeTo : null))), go(u) { if (u && innerWidth < 1024) location.href = u } }" @touchstart.passive="swStart" @touchend="swEnd" @endif>
    <x-month-switcher :month="$month" :route="$dash" :params="$keep" />

    {{-- Mobile: one column ordered by order-N. lg+: two columns (the wrappers stop being display: contents). --}}
    <div class="flex flex-col gap-3 lg:grid lg:grid-cols-2 lg:items-start lg:gap-6">
    <div class="contents lg:flex lg:flex-col lg:gap-3">
    <x-card x-data="{ slide: 0, ...swipe(() => slide = 1, () => slide = 0) }" data-no-swipe @touchstart.passive="swStart" @touchend="swEnd" class="order-1 touch-pan-y lg:order-none">
        <div x-show="slide === 0" class="flex items-center gap-4">
            <div class="relative">
                <x-budget-ring :bp="$ringBp" :over="$over" :has-budget="$budget !== null" />
                <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                    @if ($budget === null)
                        <span class="text-xs text-gray-500">Spent</span>
                        <x-money :amount="$spent" />
                    @elseif ($over)
                        <span class="text-xs font-medium text-red-600">Over Spent</span>
                        <x-money :amount="$spent - $budget" class="!text-red-600" />
                    @else
                        <x-money :amount="$left" count />
                        <span class="text-xs text-gray-500">left</span>
                    @endif
                </div>
            </div>
            <div class="text-sm text-gray-600">
                @if ($budget === null)
                    <a href="{{ route('budgets.index', ['scope' => $scope]) }}" class="font-medium text-brand-600">Set monthly budget</a>
                @else
                    <p>Budget <x-money :amount="$budget" class="!font-medium" /></p>
                    <p>Spent <x-money :amount="$spent" type="expense" class="!font-medium" /></p>
                    <p class="mt-1">{{ $daysLeft }} {{ Str::plural('day', $daysLeft) }} left</p>
                @endif
            </div>
        </div>
        <div x-show="slide === 1" x-cloak class="lg:!hidden">
            <p class="mb-2 text-sm font-medium text-gray-700">Spend trend</p>
            <x-month-bars :series="$bars" :range="$barsRange" :budget="$budget" />
        </div>
        <div class="mt-3 flex justify-center gap-2 lg:hidden">
            @foreach ([0, 1] as $i)
                <button type="button" @click="slide = {{ $i }}" :class="slide === {{ $i }} ? 'bg-brand-600' : 'bg-gray-300'" class="h-2 w-2 rounded-full" aria-label="Slide {{ $i + 1 }}"></button>
            @endforeach
        </div>
    </x-card>

    <div class="order-2 grid {{ auth()->user()->bills_enabled ? 'grid-cols-3' : 'grid-cols-2' }} divide-x bg-white py-3 text-center shadow-sm sm:rounded-lg lg:order-none">
        @if ($isFamily)
            <div><p class="text-xs text-gray-500">Members' spend</p><a href="#members" class="font-semibold text-brand-600">{{ count($members) }} {{ Str::plural('member', count($members)) }}</a></div>
        @elseif (auth()->user()->accounts_enabled)
            <div><p class="text-xs text-gray-500">Account Balance</p><x-money :amount="$balance" count /></div>
        @elseif (auth()->user()->income_enabled)
            <div><p class="text-xs text-gray-500">Income this month</p><x-money :amount="$income" type="income" count /></div>
        @endif
        @if (auth()->user()->bills_enabled)
        <a href="{{ route('bills.index', ['scope' => $scope]) }}" class="block">
            <p class="text-xs text-gray-500">Bills Due @if ($billsDue['overdue'])<span class="inline-block h-2 w-2 rounded-full bg-red-500" title="Overdue"></span>@endif</p>
            @if ($billsDue['count'])
                <x-money :amount="$billsDue['total']" /><p class="text-xs text-gray-500">{{ $billsDue['count'] }} {{ Str::plural('bill', $billsDue['count']) }}</p>
            @else
                <span class="font-semibold text-gray-400">None</span>
            @endif
        </a>
        @endif
        <div><p class="text-xs text-gray-500">Spend</p><x-money :amount="$spent" type="expense" count /></div>
    </div>

    <x-card title="Spend trend" class="hidden lg:block"><x-month-bars :series="$bars" :range="$barsRange" :budget="$budget" /></x-card>

    <x-card class="order-6 lg:order-none">
        <h3 class="mb-2 text-lg font-medium text-gray-900">Latest Transactions</h3>
        <div class="-mx-4 divide-y sm:-mx-6">
            @forelse ($latest as $transaction)
                <x-transaction-row :transaction="$transaction" :show-creator="$isFamily" />
            @empty
                <p class="px-4 py-4 text-center text-sm text-gray-500">No transactions this month.</p>
            @endforelse
        </div>
        @if ($latest->isNotEmpty())<a href="{{ route($listRoute) }}" class="mt-2 block text-center text-sm font-medium text-brand-600">See all</a>@endif
    </x-card>
    </div>
    <div class="contents lg:flex lg:flex-col lg:gap-3">
    @if ($alerts)
        <x-card title="Budget alerts" class="order-3 lg:order-none">
            <ul class="space-y-2">
                @foreach ($alerts as $a)
                    <li class="flex items-center gap-3 rounded-lg px-3 py-2 {{ $a['level'] === 'red' ? 'bg-red-50 text-red-700' : 'bg-amber-50 text-amber-700' }}">
                        <x-icon-badge :icon="$a['category']->icon" :color="$a['category']->color" size="sm" />
                        <span class="flex-1 truncate">{{ $a['category']->name }}</span>
                        <span class="text-sm tabular-nums">{{ \App\Support\Money::format($a['spent']) }} / {{ \App\Support\Money::format($a['budget']) }}</span>
                    </li>
                @endforeach
            </ul>
        </x-card>
    @endif

    @if (auth()->user()->goals_enabled && $topGoals->isNotEmpty())
        <x-card class="order-5 lg:order-none">
            <div class="mb-1 flex items-center justify-between">
                <h3 class="text-lg font-medium text-gray-900">Goals</h3>
                <a href="{{ route('goals.index', ['scope' => $scope]) }}" class="text-sm font-medium text-brand-600">See all</a>
            </div>
            <div class="divide-y">@foreach ($topGoals as $goal)<x-goal-row :goal="$goal" />@endforeach</div>
        </x-card>
    @endif

    <x-card class="order-7 lg:order-none">
        <div class="mb-3 flex items-center justify-between">
            <h3 class="text-lg font-medium text-gray-900">Top Spend Areas</h3>
            @if (count($areas) > 5)<a href="{{ route('dashboard.areas', ['scope' => $scope, 'month' => $m]) }}" class="text-sm font-medium text-brand-600">See all</a>@endif
        </div>
        @if ($areas)
            <div class="flex justify-center">
                <x-donut :slices="collect($areas)->map(fn ($a) => ['bp' => $a['bp'], 'color' => $a['category']->color])->all()">
                    <span class="text-xs text-gray-500">Total</span>
                    <x-money :amount="$spent" />
                </x-donut>
            </div>
            <div class="mt-3 divide-y">
                @foreach (array_slice($areas, 0, 5) as $area)
                    <x-area-row :area="$area" :params="['month' => $month->format('Y-m')]" />
                @endforeach
            </div>
        @else
            <p class="py-4 text-center text-sm text-gray-500">No spending this month.</p>
        @endif
    </x-card>

    @if ($isFamily)
        <x-card title="Member-wise spend" id="members" class="order-8 lg:order-none">
            <ul class="divide-y">
                @foreach ($members as $member)
                    <li class="flex items-center gap-3 py-2">
                        <span class="flex-1 truncate text-gray-900">{{ $member['name'] }}</span>
                        <x-money :amount="$member['amount']" />
                        <span class="w-16 text-right text-xs text-gray-500">{{ $member['percent'] }}%</span>
                    </li>
                @endforeach
            </ul>
        </x-card>
    @endif
    @if (auth()->user()->bills_enabled && $upcomingBills->isNotEmpty())
    <x-card class="order-9 lg:order-none">
        <div class="mb-2 flex items-center justify-between">
            <h3 class="text-lg font-medium text-gray-900">Upcoming bills</h3>
            <a href="{{ route('bills.index', ['scope' => $scope]) }}" class="text-sm font-medium text-brand-600">See all</a>
        </div>
        <ul class="divide-y">
            @foreach ($upcomingBills as $bill)
                <li class="flex items-center gap-3 py-2">
                    <x-icon-badge :icon="$bill->category->icon" :color="$bill->category->color" size="sm" />
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-gray-900">{{ $bill->name }}</p>
                        <p class="text-xs {{ $bill->status() === 'overdue' ? 'text-red-600' : 'text-gray-500' }}">{{ $bill->next_due_on->format('d M') }}@if ($bill->status() === 'overdue') · overdue @endif</p>
                    </div>
                    <x-money :amount="$bill->amount" />
                </li>
            @endforeach
        </ul>
    </x-card>
    @endif
    </div>
    </div>

    </div>

    <x-fab :href="route('transactions.create', ['scope' => $scope])" wide label="Add transaction" />
</x-app-layout>
