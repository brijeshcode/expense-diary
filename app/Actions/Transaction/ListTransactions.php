<?php

namespace App\Actions\Transaction;

use App\Enums\TransactionType;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class ListTransactions
{
    /**
     * Month list for "My Money" (personal) or "Family". The household comes from the user's membership.
     *
     * @return array{transactions: Collection, income: int, expense: int}
     */
    public function handle(User $user, string $scope, CarbonInterface $month): array
    {
        $transactions = Transaction::query()->inMonth($month)->inScope($user, $scope)->with(['category', 'account', 'toAccount', 'creator'])
            ->orderByDesc('date')->orderByDesc('id')->get();

        return [
            'transactions' => $transactions,
            'income' => (int) $transactions->where('type', TransactionType::Income)->sum('amount'),
            'expense' => (int) $transactions->where('type', TransactionType::Expense)->sum('amount'),
        ];
    }
}
