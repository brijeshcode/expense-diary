<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;

class CategoryPolicy
{
    // Personal: owner. Family: any current household member.
    public function manage(User $user, Category $category): bool
    {
        return $category->isFamily()
            ? $user->households()->whereKey($category->household_id)->exists()
            : $category->user_id === $user->id;
    }
}
