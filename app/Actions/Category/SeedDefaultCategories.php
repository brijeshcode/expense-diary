<?php

namespace App\Actions\Category;

use App\Models\Category;
use App\Models\Household;
use App\Models\User;

class SeedDefaultCategories
{
    /** [name, icon]; colours cycle through the palette so neighbours differ. */
    public const EXPENSE = [
        ['A/c to A/c', 'arrow-left-right'],
        ['Air tickets', 'plane'],
        ['Beauty/Fitness', 'sparkles'],
        ['Bike', 'bike'],
        ['Bills/Utilities', 'receipt'],
        ['Books', 'book-open'],
        ['Breakfast', 'egg-fried'],
        ['Bus Fare', 'bus'],
        ['Business', 'briefcase'],
        ['Cable', 'tv'],
        ['Car', 'car'],
        ['Cash Spend', 'banknote'],
        ['CC Bill Payment', 'credit-card'],
        ['Cigarettes', 'cigarette'],
        ['Clothes', 'shirt'],
        ['Coffee', 'coffee'],
        ['Cookies', 'cookie'],
        ['Courier', 'package'],
        ['Cycle', 'bike'],
        ['Daily Care', 'bath'],
        ['Dining', 'utensils'],
        ['Dinner', 'utensils-crossed'],
        ['Disco', 'music'],
        ['Donation', 'heart-handshake'],
        ['Drinks', 'cup-soda'],
        ['Education', 'graduation-cap'],
        ['Electricity', 'zap'],
        ['Electronics', 'laptop'],
        ['EMI', 'percent'],
        ['Entertainment', 'clapperboard'],
        ['Fast Food', 'pizza'],
        ['Finance', 'landmark'],
        ['Flowers', 'flower'],
        ['Food & Drinks', 'utensils'],
        ['Fruits', 'apple'],
        ['Games', 'gamepad-2'],
        ['Gas', 'flame'],
        ['Gifts', 'gift'],
        ['Gold', 'coins'],
        ['Grocery', 'shopping-cart'],
        ['Gym', 'dumbbell'],
        ['Health', 'heart-pulse'],
        ['Hotel', 'bed'],
        ['Household', 'sofa'],
        ['Ice-cream', 'ice-cream-cone'],
        ['IMPS', 'send'],
        ['Insurance', 'shield-check'],
        ['Interest', 'trending-up'],
        ['Investments', 'trending-up'],
        ['Jewellery', 'gem'],
        ['Kids', 'baby'],
        ['Loan', 'hand-coins'],
        ['Lunch', 'salad'],
        ['Maid/Driver', 'users'],
        ['Maintenance', 'wrench'],
        ['Medical', 'pill'],
        ['Miscellaneous', 'shapes'],
        ['Mobile', 'smartphone'],
        ['Music', 'music'],
        ['Mutual Funds', 'chart-pie'],
        ['Office', 'building-2'],
        ['Others', 'ellipsis'],
        ['Pastries', 'cake-slice'],
        ['Personal Care', 'scissors'],
        ['Pets', 'paw-print'],
        ['Post Office', 'mail'],
        ['Prepaid Wallet', 'wallet'],
        ['Printing/Scanning', 'printer'],
        ['Pub', 'beer'],
        ['Rent/Mortgage', 'house'],
        ['Salon', 'scissors'],
        ['Savings', 'piggy-bank'],
        ['Shoes', 'footprints'],
        ['Shopping', 'shopping-bag'],
        ['Spa', 'flower-2'],
        ['Stationery', 'pencil'],
        ['Stocks', 'chart-column'],
        ['Tax', 'receipt-text'],
        ['Taxi', 'car-taxi-front'],
        ['Toys', 'puzzle'],
        ['Transport', 'train'],
        ['Travel', 'luggage'],
        ['UPI', 'qr-code'],
        ['Vacation', 'tree-palm'],
        ['Water', 'droplet'],
    ];

    public const QUICK = [
        'A/c to A/c', 'Bills/Utilities', 'CC Bill Payment', 'Education', 'EMI', 'Entertainment', 'Food & Drinks', 'Grocery',
        'Health', 'Insurance', 'Investments', 'Loan', 'Others', 'Rent/Mortgage', 'Shopping', 'Travel',
    ];

    public const INCOME = [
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
        $colors = config('money.colors');

        foreach (self::EXPENSE as $i => [$name, $icon]) {
            Category::create([
                $ownerColumn => $owner->id, 'name' => $name, 'type' => 'expense', 'icon' => $icon,
                'color' => $colors[$i % count($colors)], 'is_quick' => in_array($name, self::QUICK, true),
            ]);
        }
        foreach (self::INCOME as [$name, $icon, $color]) {
            Category::create([$ownerColumn => $owner->id, 'name' => $name, 'type' => 'income', 'icon' => $icon, 'color' => $color]);
        }
    }
}
