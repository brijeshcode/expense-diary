<?php

namespace App\Actions\Dashboard;

use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Period;
use Carbon\CarbonImmutable;

class CategorySpend
{
    public const PER_PAGE = 50;

    public function __construct(private PeriodSpend $series, private MonthlyTotals $totals) {}

    /**
     * One category's bars and its transactions in $period (newest first, 50 per page). For "all" the bars are yearly
     * from the first transaction to this year, and the category's own span gives the averages. The caller authorizes the category.
     */
    public function handle(User $user, Category $category, Period $period, string $bars = '6'): array
    {
        $scope = $category->isFamily() ? 'family' : 'personal';
        $isAll = $period->kind === 'all';
        $query = Transaction::query()->inScope($user, $scope)->where('type', TransactionType::Expense)->where('category_id', $category->id);
        $total = $this->totals->period($user, $scope, $period)['cat'][$category->id] ?? 0;

        $first = $isAll && ($min = (clone $query)->min('date')) ? CarbonImmutable::parse($min) : null;
        $months = $first ? (now()->year - $first->year) * 12 + now()->month - $first->month + 1 : 0;

        return [
            'scope' => $scope,
            'series' => match (true) {
                $isAll => $this->series->handle($user, $scope, Period::year(now()), 'all', $category->id),
                $period->hasSeries() => $this->series->handle($user, $scope, $period, $bars, $category->id),
                default => [],
            },
            'transactions' => $query->inPeriod($period)->with(['category', 'account', 'creator'])->orderByDesc('date')->orderByDesc('id')
                ->paginate(self::PER_PAGE)->withQueryString(),
            'total' => $total,
            'since' => $first,
            'monthlyAvg' => $months ? intdiv($total, $months) : null,
            'yearlyAvg' => $months ? intdiv($total * 12, $months) : null,
        ];
    }
}
