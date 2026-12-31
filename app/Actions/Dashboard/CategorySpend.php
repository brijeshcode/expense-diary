<?php

namespace App\Actions\Dashboard;

use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonInterface;

class CategorySpend
{
    public function __construct(private MonthlySpend $series) {}

    /** One category's last 6 months and its transactions for $month. The caller authorizes the category. */
    public function handle(User $user, Category $category, CarbonInterface $month): array
    {
        $scope = $category->isFamily() ? 'family' : 'personal';
        $expenses = fn () => Transaction::query()->inScope($user, $scope)
            ->where('type', TransactionType::Expense)->where('category_id', $category->id);
        $transactions = $expenses()->inMonth($month)->with(['category', 'account', 'creator'])->orderByDesc('date')->orderByDesc('id')->get();

        return [
            'scope' => $scope,
            'series' => $this->series->handle($expenses(), $month),
            'transactions' => $transactions,
            'total' => (int) $transactions->sum('amount'),
        ];
    }
}
