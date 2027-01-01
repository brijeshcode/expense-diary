@php
    $months = $transactions->getCollection()->groupBy(fn ($t) => $t->date->format('Y-m'));
@endphp
@foreach ($months as $ym => $monthRows)
    @if ($ym !== ($after ?? ''))
        <div class="flex items-center justify-between px-4 pt-2 text-sm font-semibold uppercase tracking-wide text-gray-700 sm:px-0">
            <span>{{ strtoupper(\Illuminate\Support\Carbon::createFromFormat('!Y-m', $ym)->format('M Y')) }}</span>
            <x-money :amount="$monthTotals[$ym] ?? 0" type="expense" />
        </div>
    @endif
    @foreach ($monthRows->groupBy(fn ($t) => $t->date->toDateString()) as $date => $items)
        <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
            @php $dayTotal = $items->where('type', \App\Enums\TransactionType::Expense)->sum('amount'); @endphp
            <p class="day-head flex items-center justify-between bg-gray-50 px-4 py-1.5 text-xs font-semibold uppercase tracking-wide text-gray-500">
                <span>{{ \Illuminate\Support\Carbon::parse($date)->format('D, j M') }}</span>
                @if ($dayTotal)<span class="text-sm normal-case tracking-normal text-red-600">{{ \App\Support\Money::format($dayTotal) }}</span>@endif
            </p>
            <div class="divide-y">
                @foreach ($items as $transaction)
                    <x-transaction-row :transaction="$transaction" :show-creator="$isFamily" />
                @endforeach
            </div>
        </div>
    @endforeach
@endforeach
