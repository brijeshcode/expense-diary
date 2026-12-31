<?php

namespace App\Actions\Dashboard;

use App\Support\Period;
use Illuminate\Database\Eloquent\Builder;

class PeriodSpend
{
    /**
     * Expense totals (paise) for the last $count periods ending at $selected, oldest first, zero periods included.
     * $expenses must already be scoped and limited to expense rows.
     *
     * @return list<array{period: Period, label: string, total: int}>
     */
    public function handle(Builder $expenses, Period $selected, int $count = 6): array
    {
        $periods = $selected->series($count);
        $rows = (clone $expenses)
            ->whereDate('date', '>=', $periods[0]->from)->whereDate('date', '<=', $selected->to)
            ->get(['date', 'amount'])
            ->map(fn ($t) => [$t->date->toDateString(), $t->amount]);

        return array_map(fn (Period $p) => [
            'period' => $p,
            'label' => $p->label(),
            'total' => (int) $rows->filter(fn ($r) => $r[0] >= $p->from->toDateString() && $r[0] <= $p->to->toDateString())->sum(1),
        ], $periods);
    }
}
