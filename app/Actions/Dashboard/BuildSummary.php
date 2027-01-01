<?php

namespace App\Actions\Dashboard;

use App\Models\Transaction;
use App\Models\User;
use App\Support\Period;

class BuildSummary
{
    public function __construct(private PeriodSpend $series, private SpendAreas $areas, private MonthlyTotals $totals, private DailySpend $daily) {}

    /** Summary page for a scope ("personal" or "family") and period. Money is paise. */
    public function handle(User $user, string $scope, Period $period, string $bars = '6', string $heat = '12m'): array
    {
        $totals = $this->totals->period($user, $scope, $period);
        $span = $this->totals->span($user, $scope);
        $inPeriod = fn () => Transaction::query()->inScope($user, $scope)->inPeriod($period);

        return [
            'spent' => $totals['expense'],
            'income' => $totals['income'],
            'count' => $period->kind === 'all' ? $inPeriod()->count() : null,
            'since' => $span[0] ?? null,
            'series' => $period->hasSeries() ? $this->series->handle($user, $scope, $period, $bars) : [],
            'latest' => $inPeriod()->with(['category', 'account', 'toAccount', 'creator'])
                ->orderByDesc('date')->orderByDesc('id')->limit(3)->get(),
            'areas' => $this->areas->handle($user, $scope, $period, $totals['expense']),
            'days' => $this->daily->handle($user, $scope, $heat),
            'heatYears' => $span ? range($span[1]->year, $span[0]->year) : [],
            'firstYear' => $span ? $span[0]->year : now()->year,
        ];
    }
}
