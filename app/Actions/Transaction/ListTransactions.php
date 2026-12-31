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
        $query = Transaction::query()->inMonth($month);

        if ($scope === 'family') {
            $household = $user->household();
            $household ? $query->familyOf($household) : $query->whereRaw('1 = 0');
        } else {
            $query->personalOf($user);
        }

        $transactions = $query->with(['category', 'account', 'toAccount', 'creator'])
            ->orderByDesc('date')->orderByDesc('id')->get();

        return [
            'transactions' => $transactions,
            'income' => (int) $transactions->where('type', TransactionType::Income)->sum('amount'),
            'expense' => (int) $transactions->where('type', TransactionType::Expense)->sum('amount'),
        ];
    }
}
