<?php

namespace App\Actions\Dashboard;

use App\Enums\TransactionType;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Period;

class BuildSummary
{
    public function __construct(private PeriodSpend $series, private SpendAreas $areas) {}

    /** Summary page for a scope ("personal" or "family") and period. Money is paise. */
    public function handle(User $user, string $scope, Period $period): array
    {
        $inScope = fn () => Transaction::query()->inScope($user, $scope);
        $expenses = fn () => $inScope()->where('type', TransactionType::Expense);
        $spent = (int) $expenses()->inPeriod($period)->sum('amount');
        $first = $inScope()->min('date');

        return [
            'spent' => $spent,
            'income' => (int) $inScope()->where('type', TransactionType::Income)->inPeriod($period)->sum('amount'),
            'series' => $period->hasSeries() ? $this->series->handle($expenses(), $period) : [],
            'latest' => $inScope()->inPeriod($period)->with(['category', 'account', 'toAccount', 'creator'])
                ->orderByDesc('date')->orderByDesc('id')->limit(3)->get(),
            'areas' => $this->areas->handle($expenses(), $period, $spent),
            'firstYear' => $first ? (int) substr($first, 0, 4) : now()->year,
        ];
    }
}
