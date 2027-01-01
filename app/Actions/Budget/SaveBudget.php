<?php

namespace App\Actions\Budget;

use App\Models\Category;
use App\Models\CategoryBudget;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class SaveBudget
{
    /** Overall monthly budget for the scope's holder (the user, or their own household). Null clears it. */
    public function overall(User $user, string $scope, ?int $amount): void
    {
        $holder = $user->holderFor($scope)
            ?? throw ValidationException::withMessages(['scope' => 'Join a family group first.']);
        $holder->forceFill(['monthly_budget' => $amount])->save();
    }

    /** Per-category budget; the category must be an expense category of this scope. Null clears it. */
    public function category(User $user, string $scope, Category $category, ?int $amount): void
    {
        $holder = $user->holderFor($scope);
        $owns = $holder && $category->type->value === 'expense'
            && ($scope === 'family' ? $category->household_id === $holder->id : $category->user_id === $holder->id);
        if (! $owns) {
            throw ValidationException::withMessages(['category_id' => 'Pick one of your expense categories.']);
        }

        $amount === null
            ? CategoryBudget::where('category_id', $category->id)->delete()
            : CategoryBudget::updateOrCreate(['category_id' => $category->id], ['amount' => $amount]);
    }
}
