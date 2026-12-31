<?php

namespace App\Policies;

use App\Models\Household;
use App\Models\User;

class HouseholdPolicy
{
    public function view(User $user, Household $household): bool
    {
        return $user->isMemberOf($household);
    }

    public function manage(User $user, Household $household): bool
    {
        return $user->isOwnerOf($household);
    }

    public function removeMember(User $user, Household $household, User $target): bool
    {
        return $user->isOwnerOf($household) && $user->isNot($target) && $target->isMemberOf($household);
    }

    // Owner leaves only by deleting the household once alone.
    public function leave(User $user, Household $household): bool
    {
        return $user->isMemberOf($household) && ! $user->isOwnerOf($household);
    }

    public function delete(User $user, Household $household): bool
    {
        return $user->isOwnerOf($household) && $household->users()->count() === 1;
    }
}
