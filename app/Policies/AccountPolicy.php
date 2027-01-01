<?php

namespace App\Policies;

use App\Models\Account;
use App\Models\User;

class AccountPolicy
{
    // Accounts are private to their owner.
    public function manage(User $user, Account $account): bool
    {
        return $account->user_id === $user->id;
    }
}
