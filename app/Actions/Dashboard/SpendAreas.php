<?php

namespace App\Actions\Dashboard;

use App\Models\Category;
use App\Models\User;
use App\Support\Money;
use App\Support\Period;

class SpendAreas
{
    public function __construct(private MonthlyTotals $totals) {}

    /** Spend per expense category in $period, biggest first, with share and increase over the previous period. */
    public function handle(User $user, string $scope, Period $period, int $spent): array
    {
        $previous = $period->shift(-1);
        $now = $this->totals->period($user, $scope, $period)['cat'];
        $before = $previous ? $this->totals->period($user, $scope, $previous)['cat'] : [];
        $categories = Category::whereIn('id', array_keys($now))->get()->keyBy('id');
        arsort($now);

        return collect($now)->map(function ($total, $categoryId) use ($categories, $before, $spent) {
            $prev = (int) ($before[$categoryId] ?? 0);

            return [
                'category' => $categories[$categoryId],
                'amount' => $total,
                'bp' => Money::basisPoints($total, $spent),
                'percent' => Money::percent($total, $spent),
                'moreThanLast' => $total > $prev ? $total - $prev : null,
            ];
        })->values()->all();
    }
}
