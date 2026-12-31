<?php

namespace App\Actions\Dashboard;

use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Period;

class CategorySpend
{
    public function __construct(private PeriodSpend $series) {}

    /** One category's last 6 periods and its transactions in $period. The caller authorizes the category. */
    public function handle(User $user, Category $category, Period $period): array
    {
        $scope = $category->isFamily() ? 'family' : 'personal';
        $expenses = fn () => Transaction::query()->inScope($user, $scope)
            ->where('type', TransactionType::Expense)->where('category_id', $category->id);
        $transactions = $expenses()->inPeriod($period)->with(['category', 'account', 'creator'])->orderByDesc('date')->orderByDesc('id')->get();

        return [
            'scope' => $scope,
            'series' => $period->hasSeries() ? $this->series->handle($expenses(), $period) : [],
            'transactions' => $transactions,
            'total' => (int) $transactions->sum('amount'),
        ];
    }
}
