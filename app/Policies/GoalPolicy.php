<?php

namespace App\Policies;

use App\Models\Goal;
use App\Models\User;

class GoalPolicy
{
    // Personal: owner. Family: any current household member.
    public function manage(User $user, Goal $goal): bool
    {
        return $goal->canBeManagedBy($user);
    }
}
