<?php

namespace App\Policies;

use App\Enums\TransactionScope;
use App\Models\Transaction;
use App\Models\User;

class TransactionPolicy
{
    public function view(User $user, Transaction $transaction): bool
    {
        if ($transaction->scope === TransactionScope::Personal) {
            return $transaction->created_by === $user->id;
        }

        return $user->households()->whereKey($transaction->household_id)->exists();
    }

    // Only the creator edits or deletes.
    public function manage(User $user, Transaction $transaction): bool
    {
        return $transaction->created_by === $user->id;
    }
}
