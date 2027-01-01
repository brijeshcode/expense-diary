@php
    $isFamily = $scope === 'family';
    $listRoute = $isFamily ? 'transactions.family' : 'transactions.index';
    $days = $transactions->getCollection()->groupBy(fn ($t) => $t->date->toDateString());
    $keep = request()->except(['page', 'view', 'period', 'month', 'from', 'to']);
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

        <div class="grid grid-cols-3 divide-x bg-white py-3 text-center shadow-sm sm:rounded-lg">
            <div><p class="text-xs text-gray-500">Income</p><x-money :amount="$income" type="income" /></div>
            <div><p class="text-xs text-gray-500">Expense</p><x-money :amount="$expense" type="expense" /></div>
            <div><p class="text-xs text-gray-500">Balance</p><x-money :amount="$income - $expense" /></div>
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
                            @foreach ((auth()->user()->accounts_enabled ? ['expense', 'income', 'transfer'] : ['expense', 'income']) as $type)<option value="{{ $type }}" @selected(($filters['type'] ?? null) === $type)>{{ ucfirst($type) }}</option>@endforeach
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

        @if (! $isFamily && auth()->user()->accounts_enabled)
            <x-card title="Accounts">
                <ul class="divide-y">
                    @forelse ($accounts as $account)
                        <li class="flex items-center gap-3 py-2">
                            <x-icon-badge :icon="$account->icon" :color="$account->color" size="sm" />
                            <span class="flex-1 truncate text-gray-900">{{ $account->name }}</span>
                            <x-money :amount="$account->balance()" />
                        </li>
                    @empty
                        <li class="py-2 text-sm text-gray-500">Add an account to start tracking.</li>
                    @endforelse
                </ul>
                <a href="{{ route('accounts.index') }}" class="mt-2 inline-block text-sm font-medium text-brand-600">Manage accounts</a>
            </x-card>
        @endif

        @forelse ($days as $date => $items)
            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                <p class="bg-gray-50 px-4 py-1.5 text-xs font-semibold uppercase tracking-wide text-gray-500">{{ \Illuminate\Support\Carbon::parse($date)->format('D, j M') }}</p>
                <div class="divide-y">
                    @foreach ($items as $transaction)
                        <x-transaction-row :transaction="$transaction" :show-creator="$isFamily" />
                    @endforeach
                </div>
            </div>
        @empty
            <p class="py-8 text-center text-gray-500">No transactions in this period.</p>
        @endforelse

        {{ $transactions->links() }}
    </div>

    <x-fab :href="route('transactions.create', ['scope' => $scope])" wide label="Add transaction" />
</x-app-layout>
