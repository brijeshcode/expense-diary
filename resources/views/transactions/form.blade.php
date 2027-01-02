@php
    $isEdit = $transaction->exists;
    $selectedAccount = old('account_id', $transaction->account_id);
    $selectedTo = old('to_account_id', $transaction->to_account_id);
    $selectedCategory = $personalCategories->merge($familyCategories)->firstWhere('id', (int) old('category_id', $transaction->category_id));
    $useAccounts = auth()->user()->accounts_enabled;
    $canTransfer = $useAccounts && $accounts->count() >= 2;
@endphp
<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">{{ $isEdit ? __('Edit transaction') : __('Add transaction') }}</h2></x-slot>

    <x-card>
        <form method="POST" action="{{ $isEdit ? route('transactions.update', $transaction) : route('transactions.store') }}" class="space-y-4"
            x-data="{ type: @js(old('type', $transaction->type->value)), scope: @js(old('scope', $transaction->scope->value)), categoryId: @js((string) old('category_id', $transaction->category_id)), more: @js((bool) ($selectedCategory && ! $selectedCategory->is_quick)), open: false, q: '', description: @js(old('description', $transaction->description) ?? ''), sugg: [], loading: false, timer: null,
                search() {
                    clearTimeout(this.timer);
                    if (this.description.trim().length < 2) { this.sugg = []; this.loading = false; return; }
                    this.loading = true;
                    this.timer = setTimeout(async () => {
                        const r = await fetch(@js(route('transactions.suggestions')) + '?' + new URLSearchParams({ q: this.description.trim(), scope: this.scope, type: this.type }), { headers: { Accept: 'application/json' } });
                        this.sugg = r.ok ? await r.json() : [];
                        this.loading = false;
                    }, 250);
                },
                pick(s) { this.description = s.description; this.categoryId = String(s.category_id); this.open = false; this.sugg = []; } }"
            x-init="$watch('type', () => categoryId = ''); $watch('scope', () => categoryId = '')"
            x-effect="if (type === 'transfer') scope = 'personal'">
            @csrf
            @if ($isEdit) @method('PUT') @endif

            @php $types = array_filter(['expense' => 'Expense', 'income' => 'Income', 'transfer' => 'Transfer'], fn ($k) => ($k !== 'income' || auth()->user()->income_enabled) && ($k !== 'transfer' || $useAccounts), ARRAY_FILTER_USE_KEY); @endphp
            @if (count($types) > 1)
                <x-segmented name="type" model="type" :options="$types" :disabled="$canTransfer ? [] : ['transfer']" />
            @else
                <input type="hidden" name="type" value="expense">
            @endif
            @if ($useAccounts && ! $canTransfer)<p class="-mt-2 text-xs text-gray-500">Add two accounts to transfer</p>@endif

            <div>
                <x-input-label for="amount" value="Amount (₹)" />
                <x-text-input id="amount" name="amount" inputmode="decimal" autocomplete="off" placeholder="0.00" class="mt-1 block w-full text-3xl font-semibold" :value="old('amount', $amountInput)" required autofocus />
                <x-input-error :messages="$errors->get('amount')" class="mt-1" />
            </div>

            <div class="space-y-2">
                @if ($hasHousehold)
                    <div x-show="type !== 'transfer'">
                        <x-segmented name="scope" model="scope" :options="['personal' => 'Personal', 'family' => 'Family']" />
                    </div>
                @else
                    <input type="hidden" name="scope" value="personal">
                @endif
                <x-input-error :messages="$errors->get('scope')" />
            </div>

            <div x-show="type !== 'transfer'" class="relative" @click.outside="sugg = []">
                <x-input-label for="description"><span x-text="type === 'income' ? 'Received from?' : 'Where did you spend?'">Where did you spend?</span></x-input-label>
                <x-text-input id="description" name="description" class="mt-1 block w-full" maxlength="120" autocomplete="off" x-model="description" @input="search()" />
                <ul x-show="sugg.length || loading" x-cloak x-transition.opacity.duration.150ms class="absolute z-10 mt-1 w-full divide-y rounded-lg border bg-white shadow">
                    <template x-if="loading && ! sugg.length"><li class="space-y-2 px-3 py-3" aria-hidden="true"><div class="skeleton h-3 w-2/3 rounded bg-gray-200"></div><div class="skeleton h-3 w-1/2 rounded bg-gray-200"></div></li></template>
                    <template x-for="s in sugg" :key="s.description">
                        <li><button type="button" @click="pick(s)" class="flex w-full items-center justify-between gap-2 px-3 py-2 text-left text-sm hover:bg-gray-50">
                            <span class="truncate text-gray-900" x-text="s.description"></span><span class="shrink-0 text-xs text-gray-500" x-text="s.category_name"></span>
                        </button></li>
                    </template>
                </ul>
                <x-input-error :messages="$errors->get('description')" class="mt-1" />
            </div>

            <div x-show="type !== 'transfer'">
                <div class="mb-2 flex items-center justify-between gap-2">
                    <x-input-label value="Category" />
                    <input type="search" x-show="open || ! categoryId" x-model="q" placeholder="Search" class="w-32 rounded-md border-gray-300 px-2 py-1 text-xs">
                </div>
                <div x-show="open || ! categoryId" class="grid grid-cols-4 gap-2 sm:grid-cols-6 lg:grid-cols-8">
                    <x-category-picker :categories="$personalCategories" scope="personal" />
                    <x-category-picker :categories="$familyCategories" scope="family" />
                </div>
                <div x-show="categoryId && ! open" x-cloak>
                    <x-category-picker :categories="$personalCategories" scope="personal" selected />
                    <x-category-picker :categories="$familyCategories" scope="family" selected />
                </div>
                <button type="button" x-show="! q && (open || ! categoryId)" @click="more = ! more" class="mt-2 text-sm font-medium text-brand-600" x-text="more ? 'Less' : 'More'">More</button>
                <input type="hidden" name="category_id" :value="categoryId" :disabled="type === 'transfer'">
                <x-input-error :messages="$errors->get('category_id')" class="mt-1" />
            </div>

            @if ($useAccounts)
            <div>
                <x-input-label for="account_id"><span x-text="type === 'transfer' ? 'From account' : 'Account'">Account</span></x-input-label>
                <x-select-input id="account_id" name="account_id" class="mt-1" x-bind:required="type === 'transfer'">
                    <template x-if="type !== 'transfer'"><option value="">No account</option></template>
                    @foreach ($accounts as $account)
                        <option value="{{ $account->id }}" @selected((int) $selectedAccount === $account->id)>{{ $account->name }}</option>
                    @endforeach
                </x-select-input>
                <x-input-error :messages="$errors->get('account_id')" class="mt-1" />
                @if ($accounts->isEmpty())
                    <p class="mt-1 text-sm text-gray-500">Optional. <a class="text-brand-600" href="{{ route('accounts.create') }}">Add an account</a> to track balances.</p>
                @endif
            </div>

            <div x-show="type === 'transfer'">
                <x-input-label for="to_account_id" value="To account" />
                <x-select-input id="to_account_id" name="to_account_id" class="mt-1" x-bind:disabled="type !== 'transfer'">
                    @foreach ($accounts as $account)
                        <option value="{{ $account->id }}" @selected((int) $selectedTo === $account->id)>{{ $account->name }}</option>
                    @endforeach
                </x-select-input>
                <x-input-error :messages="$errors->get('to_account_id')" class="mt-1" />
            </div>
            @endif

            <div>
                <x-input-label for="date" value="Date" />
                <x-text-input id="date" name="date" type="date" max="{{ now()->addDay()->format('Y-m-d') }}" x-data x-init="$el.max = new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10)" x-on:change="if ($el.value > $el.max) $el.value = $el.max" class="mt-1 block w-full" :value="old('date', $transaction->date->format('Y-m-d'))" required />
                <x-input-error :messages="$errors->get('date')" class="mt-1" />
            </div>

            <div>
                <x-input-label for="note" value="Note" />
                <x-text-input id="note" name="note" class="mt-1 block w-full" maxlength="255" :value="old('note', $transaction->note)" />
                <x-input-error :messages="$errors->get('note')" class="mt-1" />
            </div>

            <x-primary-button class="w-full justify-center py-3">Save</x-primary-button>
        </form>
    </x-card>

    @if ($isEdit)
        <x-confirm-delete :action="route('transactions.destroy', $transaction)" thing="This transaction">Delete</x-confirm-delete>
    @endif
</x-app-layout>
