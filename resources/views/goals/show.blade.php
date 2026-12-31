@php use App\Support\Money; @endphp
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 truncate">{{ $goal->name }}</h2>
            <div class="flex gap-4 text-sm font-medium text-indigo-600">
                <a href="{{ route('goals.edit', $goal) }}">Edit</a>
                <a href="{{ route('goals.index', ['scope' => $scope]) }}">Back</a>
            </div>
        </div>
    </x-slot>
    <div class="py-4 max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-4">
        <x-form-errors />
        @if (session('status'))<p class="px-4 text-sm text-green-600 sm:px-0">{{ session('status') }}</p>@endif

        <x-card>
            <div class="flex items-center gap-3">
                <x-icon-badge :icon="$goal->icon" :color="$goal->color" size="lg" />
                <div class="flex-1">
                    <p class="text-2xl font-semibold tabular-nums">{{ Money::format($saved) }}</p>
                    <p class="text-sm text-gray-500">of {{ Money::format($goal->target_amount) }} · {{ intdiv($bp, 100) }}%</p>
                </div>
            </div>
            <div class="mt-3 h-3 overflow-hidden rounded-full bg-gray-100"><div class="h-full rounded-full" style="width: {{ $bp / 100 }}%; background-color: {{ $goal->color }}"></div></div>
            @if ($goal->target_date)
                <p class="mt-2 text-sm text-gray-600">Target {{ $goal->target_date->format('d M Y') }}@if ($perMonth) · save {{ Money::format($perMonth) }} a month @endif</p>
            @endif
        </x-card>

        <x-card title="Add or withdraw" x-data="{ kind: 'add' }">
            <form method="POST" action="{{ route('goals.contribute', $goal) }}" class="space-y-3">
                @csrf
                <x-segmented name="kind" model="kind" :options="['add' => 'Add', 'withdraw' => 'Withdraw']" />
                <div class="grid grid-cols-2 gap-2">
                    <x-text-input name="amount" inputmode="decimal" placeholder="Amount" aria-label="Amount" required />
                    <x-text-input name="date" type="date" :value="now()->toDateString()" aria-label="Date" required />
                    <x-text-input name="note" placeholder="Note (optional)" class="col-span-2" maxlength="255" />
                </div>
                <x-primary-button class="w-full justify-center">Save</x-primary-button>
            </form>
            <p class="mt-2 text-xs text-gray-500">Goal savings are tracked separately; they are not transactions and do not change account balances.</p>
        </x-card>

        <x-card title="Contributions">
            <ul class="divide-y">
                @forelse ($contributions as $c)
                    <li class="flex items-center gap-3 py-2">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-gray-900">{{ $c->note ?: ($c->amount < 0 ? 'Withdrawal' : 'Contribution') }}</p>
                            <p class="text-xs text-gray-500">{{ $c->date->format('d M Y') }} · {{ $c->adder->name }}</p>
                        </div>
                        <x-money :amount="$c->amount" :type="$c->amount < 0 ? 'expense' : 'income'" />
                    </li>
                @empty
                    <li class="py-2 text-sm text-gray-500">Nothing saved yet.</li>
                @endforelse
            </ul>
        </x-card>
    </div>
</x-app-layout>
