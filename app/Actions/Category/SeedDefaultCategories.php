<?php

namespace App\Actions\Category;

use App\Models\Category;
use App\Models\Household;
use App\Models\User;

class SeedDefaultCategories
{
    private const EXPENSE = [
        ['Food & Drinks', 'utensils', '#f97316'],
        ['Groceries', 'shopping-cart', '#22c55e'],
        ['Shopping', 'shopping-bag', '#ec4899'],
        ['Bills & Utilities', 'receipt', '#3b82f6'],
        ['Rent', 'house', '#6366f1'],
        ['EMI', 'landmark', '#8b5cf6'],
        ['Fuel', 'fuel', '#f59e0b'],
        ['Travel', 'plane', '#06b6d4'],
        ['Health', 'heart-pulse', '#ef4444'],
        ['Education', 'graduation-cap', '#14b8a6'],
        ['Entertainment', 'clapperboard', '#d946ef'],
        ['Personal Care', 'scissors', '#ec4899'],
        ['Gifts', 'gift', '#ef4444'],
        ['Investments', 'trending-up', '#84cc16'],
        ['Others', 'ellipsis', '#6366f1'],
    ];

    private const INCOME = [
        ['Salary', 'banknote', '#22c55e'],
        ['Business', 'briefcase', '#3b82f6'],
        ['Interest', 'percent', '#14b8a6'],
        ['Refund', 'rotate-ccw', '#06b6d4'],
        ['Gifts Received', 'gift', '#d946ef'],
        ['Others', 'ellipsis', '#6366f1'],
    ];

    /** Personal categories for a user, or family categories for a household. */
    public function handle(User|Household $owner): void
    {
        $ownerColumn = $owner instanceof User ? 'user_id' : 'household_id';

        foreach (['expense' => self::EXPENSE, 'income' => self::INCOME] as $type => $rows) {
            foreach ($rows as [$name, $icon, $color]) {
                Category::create([$ownerColumn => $owner->id, 'name' => $name, 'type' => $type, 'icon' => $icon, 'color' => $color]);
            }
        }
    }
}
