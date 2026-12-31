<?php

namespace App\Actions\Dashboard;

use App\Models\Category;
use App\Support\Money;
use App\Support\Period;
use Illuminate\Database\Eloquent\Builder;

class SpendAreas
{
    /** Spend per expense category in $period, biggest first, with share and increase over the previous period. */
    public function handle(Builder $expenses, Period $period, int $spent): array
    {
        $totals = fn (Period $p) => (clone $expenses)->inPeriod($p)->whereNotNull('category_id')
            ->selectRaw('category_id, sum(amount) as total')->groupBy('category_id')->pluck('total', 'category_id');
        $now = $totals($period);
        $previous = $period->shift(-1);
        $before = $previous ? $totals($previous) : collect();
        $categories = Category::whereIn('id', $now->keys())->get()->keyBy('id');

        return $now->sortDesc()->map(function ($total, $categoryId) use ($categories, $before, $spent) {
            $total = (int) $total;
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
