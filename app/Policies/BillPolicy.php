<?php

namespace App\Policies;

use App\Models\Bill;
use App\Models\User;

class BillPolicy
{
    // Personal: owner. Family: any current household member.
    public function manage(User $user, Bill $bill): bool
    {
        return $bill->canBeManagedBy($user);
    }
}
