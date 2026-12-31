<?php

namespace App\Actions\Dashboard;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

class MonthlySpend
{
    /**
     * Expense totals (paise) for the last $count months ending at $month, oldest first, zero months included.
     * $expenses must already be scoped and limited to expense rows.
     *
     * @return list<array{month: CarbonInterface, total: int}>
     */
    public function handle(Builder $expenses, CarbonInterface $month, int $count = 6): array
    {
        $first = $month->copy()->startOfMonth()->subMonthsNoOverflow($count - 1);
        $byMonth = (clone $expenses)
            ->whereDate('date', '>=', $first)->whereDate('date', '<=', $month->copy()->endOfMonth())
            ->get(['date', 'amount'])
            ->groupBy(fn ($t) => $t->date->format('Y-m'))
            ->map(fn ($rows) => (int) $rows->sum('amount'));

        return collect(range(0, $count - 1))->map(function (int $i) use ($first, $byMonth) {
            $m = $first->copy()->addMonthsNoOverflow($i);

            return ['month' => $m, 'total' => $byMonth[$m->format('Y-m')] ?? 0];
        })->all();
    }
}
