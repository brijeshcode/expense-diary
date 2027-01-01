@php
    $isFamily = $scope === 'family';
    $listRoute = $isFamily ? 'transactions.family' : 'transactions.index';
    $keep = request()->except(['page', 'after', 'fragment', 'view', 'period', 'month', 'from', 'to']);
    $filterCount = count($filters);
    $isRange = $period->kind === 'range';
@endphp
<x-app-layout wide>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800">{{ $isFamily ? $household->name : __('My Money') }}</h2>
            @if ($isFamily)
                <a href="{{ route('household.index') }}" class="text-sm font-medium text-brand-600">Manage group</a>
            @endif
        </div>
    </x-slot>

    <div x-data="{ filters: {{ ($filterCount || $isRange) ? 'true' : 'false' }} }" class="space-y-3">
        <x-period-switcher :period="$period" :route="$listRoute" :params="$keep" />
        <div class="px-4 text-right text-xs sm:px-0">
            @if ($period->kind === 'all')<a href="{{ route($listRoute, $keep + ['view' => 'monthly']) }}" class="font-medium text-brand-600">This month only</a>
            @else<a href="{{ route($listRoute, $keep + ['view' => 'all']) }}" class="font-medium text-brand-600">All transactions</a>@endif
        </div>

        <div class="grid {{ auth()->user()->income_enabled ? 'grid-cols-3' : 'grid-cols-1' }} divide-x bg-white py-3 text-center shadow-sm sm:rounded-lg">
            @if (auth()->user()->income_enabled)<div><p class="text-xs text-gray-500">Income</p><x-money :amount="$income" type="income" /></div>@endif
            <div><p class="text-xs text-gray-500">Expense</p><x-money :amount="$expense" type="expense" /></div>
            @if (auth()->user()->income_enabled)<div><p class="text-xs text-gray-500">Balance</p><x-money :amount="$income - $expense" /></div>@endif
        </div>

        <div class="flex justify-end gap-2 px-4 sm:px-0">
            <a href="{{ route('transactions.export', ['scope' => $scope] + request()->except('page')) }}" class="inline-flex items-center gap-1 rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 shadow-sm">
                @svg('lucide-download', 'h-4 w-4') Export CSV
            </a>
            <button type="button" @click="filters = ! filters" class="inline-flex items-center gap-1 rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 shadow-sm">
                @svg('lucide-filter', 'h-4 w-4') Filter @if ($filterCount || $isRange)<span class="rounded-full bg-brand-600 px-1.5 text-xs text-white">{{ $filterCount + ($isRange ? 1 : 0) }}</span>@endif
            </button>
        </div>

        <x-card x-show="filters" x-cloak x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0 -translate-y-2">
            <form method="GET" action="{{ route($listRoute) }}" class="space-y-3">
                @unless ($isRange)
                    @foreach ($period->query() as $key => $value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach
                @endunless
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <x-input-label for="f-type" value="Type" />
                        <x-select-input id="f-type" name="type">
                            <option value="">All</option>
                            @foreach (array_filter(['expense', 'income', 'transfer'], fn ($k) => ($k !== 'income' || auth()->user()->income_enabled) && ($k !== 'transfer' || auth()->user()->accounts_enabled)) as $type)<option value="{{ $type }}" @selected(($filters['type'] ?? null) === $type)>{{ ucfirst($type) }}</option>@endforeach
                        </x-select-input>
                    </div>
                    @if (auth()->user()->accounts_enabled)
                    <div>
                        <x-input-label for="f-account" value="Account" />
                        <x-select-input id="f-account" name="account">
                            <option value="">All</option>
                            @foreach ($filterAccounts as $account)<option value="{{ $account->id }}" @selected(($filters['account'] ?? null) == $account->id)>{{ $account->name }}</option>@endforeach
                        </x-select-input>
                    </div>
                    @endif
                    @if ($isFamily)
                        <div class="col-span-2">
                            <x-input-label for="f-member" value="Member" />
                            <x-select-input id="f-member" name="member">
                                <option value="">All</option>
                                @foreach ($members as $member)<option value="{{ $member->id }}" @selected(($filters['member'] ?? null) == $member->id)>{{ $member->name }}</option>@endforeach
                            </x-select-input>
                        </div>
                    @endif
                    <div>
                        <x-input-label for="f-from" value="From" />
                        <x-text-input id="f-from" type="date" name="from" class="block w-full" :value="$isRange ? $period->from->toDateString() : ''" />
                    </div>
                    <div>
                        <x-input-label for="f-to" value="To" />
                        <x-text-input id="f-to" type="date" name="to" class="block w-full" :value="$isRange ? $period->to->toDateString() : ''" />
                    </div>
                </div>
                <div>
                    <x-input-label for="f-q" value="Search description or note" />
                    <x-text-input id="f-q" name="q" class="block w-full" maxlength="100" :value="$filters['q'] ?? ''" />
                </div>
                <fieldset>
                    <legend class="text-sm font-medium text-gray-700">Categories</legend>
                    <div class="mt-1 grid max-h-40 grid-cols-2 gap-1 overflow-y-auto">
                        @foreach ($filterCategories as $category)
                            <label class="flex items-center gap-2 text-sm text-gray-700">
                                <input type="checkbox" name="categories[]" value="{{ $category->id }}" class="rounded border-gray-300 text-brand-600" @checked(in_array($category->id, $filters['categories'] ?? []))>
                                <span class="truncate">{{ $category->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <div class="flex items-center justify-between">
                    <a href="{{ route($listRoute, $period->query()) }}" class="text-sm font-medium text-gray-500">Clear</a>
                    <x-primary-button>Apply</x-primary-button>
                </div>
            </form>
        </x-card>

        <div x-data="{ next: @js($transactions->nextPageUrl()), busy: false,
                async more() {
                    if (! this.next || this.busy) return;
                    this.busy = true;
                    try {
                        const r = await fetch(this.next, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                        if (! r.ok) throw 0;
                        this.$refs.rows.insertAdjacentHTML('beforeend', await r.text());
                        this.next = r.headers.get('X-Next-Url') || null;
                    } catch (e) { location.href = this.next; }
                    this.busy = false;
                } }" class="space-y-3">
            <div x-ref="rows" class="space-y-3">
                @if ($transactions->isEmpty())
                    <p class="py-8 text-center text-gray-500">No transactions in this period.</p>
                @else
                    @include('transactions._rows')
                @endif
            </div>
            @if ($transactions->hasMorePages())
                <div x-init="new IntersectionObserver(e => e[0].isIntersecting && more(), { rootMargin: '300px' }).observe($el)" class="text-center">
                    <a x-show="next" href="{{ $transactions->nextPageUrl() }}" @click.prevent="more()" class="text-sm font-medium text-brand-600">Load more</a>
                </div>
            @endif
        </div>
    </div>

    <x-fab :href="route('transactions.create', ['scope' => $scope])" wide label="Add transaction" />
</x-app-layout>
