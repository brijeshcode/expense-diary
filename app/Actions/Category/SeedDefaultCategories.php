<?php

namespace App\Actions\Category;

use App\Models\Category;
use App\Models\Household;
use App\Models\User;

class SeedDefaultCategories
{
    /** [name, icon, colour]; colours are fixed so seeding never depends on the palette size. */
    public const EXPENSE = [
        ['A/c to A/c', 'arrow-left-right', '#ef4444'],
        ['Air tickets', 'plane', '#3b82f6'],
        ['Beauty/Fitness', 'sparkles', '#22c55e'],
        ['Bike', 'bike', '#f59e0b'],
        ['Bills/Utilities', 'receipt', '#8b5cf6'],
        ['Books', 'book-open', '#14b8a6'],
        ['Breakfast', 'egg-fried', '#ec4899'],
        ['Bus Fare', 'bus', '#f97316'],
        ['Business', 'briefcase', '#6366f1'],
        ['Cable', 'tv', '#84cc16'],
        ['Car', 'car', '#06b6d4'],
        ['Cash Spend', 'banknote', '#d946ef'],
        ['CC Bill Payment', 'credit-card', '#f43f5e'],
        ['Cigarettes', 'cigarette', '#0ea5e9'],
        ['Clothes', 'shirt', '#10b981'],
        ['Coffee', 'coffee', '#eab308'],
        ['Cookies', 'cookie', '#a855f7'],
        ['Courier', 'package', '#fb7185'],
        ['Cycle', 'bike', '#64748b'],
        ['Daily Care', 'bath', '#78716c'],
        ['Dining', 'utensils', '#ef4444'],
        ['Dinner', 'utensils-crossed', '#3b82f6'],
        ['Disco', 'music', '#22c55e'],
        ['Donation', 'heart-handshake', '#f59e0b'],
        ['Drinks', 'cup-soda', '#8b5cf6'],
        ['Education', 'graduation-cap', '#14b8a6'],
        ['Electricity', 'zap', '#ec4899'],
        ['Electronics', 'laptop', '#f97316'],
        ['EMI', 'percent', '#6366f1'],
        ['Entertainment', 'clapperboard', '#84cc16'],
        ['Fast Food', 'pizza', '#06b6d4'],
        ['Finance', 'landmark', '#d946ef'],
        ['Flowers', 'flower', '#f43f5e'],
        ['Food & Drinks', 'utensils', '#0ea5e9'],
        ['Fruits', 'apple', '#10b981'],
        ['Games', 'gamepad-2', '#eab308'],
        ['Gas', 'flame', '#a855f7'],
        ['Gifts', 'gift', '#fb7185'],
        ['Gold', 'coins', '#64748b'],
        ['Grocery', 'shopping-cart', '#78716c'],
        ['Gym', 'dumbbell', '#ef4444'],
        ['Health', 'heart-pulse', '#3b82f6'],
        ['Hotel', 'bed', '#22c55e'],
        ['Household', 'sofa', '#f59e0b'],
        ['Ice-cream', 'ice-cream-cone', '#8b5cf6'],
        ['IMPS', 'send', '#14b8a6'],
        ['Insurance', 'shield-check', '#ec4899'],
        ['Interest', 'trending-up', '#f97316'],
        ['Investments', 'trending-up', '#6366f1'],
        ['Jewellery', 'gem', '#84cc16'],
        ['Kids', 'baby', '#06b6d4'],
        ['Loan', 'hand-coins', '#d946ef'],
        ['Lunch', 'salad', '#f43f5e'],
        ['Maid/Driver', 'users', '#0ea5e9'],
        ['Maintenance', 'wrench', '#10b981'],
        ['Medical', 'pill', '#eab308'],
        ['Miscellaneous', 'shapes', '#a855f7'],
        ['Mobile', 'smartphone', '#fb7185'],
        ['Music', 'music', '#64748b'],
        ['Mutual Funds', 'chart-pie', '#78716c'],
        ['Office', 'building-2', '#ef4444'],
        ['Others', 'ellipsis', '#3b82f6'],
        ['Pastries', 'cake-slice', '#22c55e'],
        ['Personal Care', 'scissors', '#f59e0b'],
        ['Pets', 'paw-print', '#8b5cf6'],
        ['Post Office', 'mail', '#14b8a6'],
        ['Prepaid Wallet', 'wallet', '#ec4899'],
        ['Printing/Scanning', 'printer', '#f97316'],
        ['Pub', 'beer', '#6366f1'],
        ['Rent/Mortgage', 'house', '#84cc16'],
        ['Salon', 'scissors', '#06b6d4'],
        ['Savings', 'piggy-bank', '#d946ef'],
        ['Shoes', 'footprints', '#f43f5e'],
        ['Shopping', 'shopping-bag', '#0ea5e9'],
        ['Spa', 'flower-2', '#10b981'],
        ['Stationery', 'pencil', '#eab308'],
        ['Stocks', 'chart-column', '#a855f7'],
        ['Tax', 'receipt-text', '#fb7185'],
        ['Taxi', 'car-taxi-front', '#64748b'],
        ['Toys', 'puzzle', '#78716c'],
        ['Transport', 'train', '#ef4444'],
        ['Travel', 'luggage', '#3b82f6'],
        ['UPI', 'qr-code', '#22c55e'],
        ['Vacation', 'tree-palm', '#f59e0b'],
        ['Water', 'droplet', '#8b5cf6'],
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
        foreach (self::EXPENSE as [$name, $icon, $color]) {
            Category::create([
                $ownerColumn => $owner->id, 'name' => $name, 'type' => 'expense', 'icon' => $icon,
                'color' => $color, 'is_quick' => in_array($name, self::QUICK, true),
            ]);
        }
        foreach (self::INCOME as [$name, $icon, $color]) {
            Category::create([$ownerColumn => $owner->id, 'name' => $name, 'type' => 'income', 'icon' => $icon, 'color' => $color]);
        }
    }
}
