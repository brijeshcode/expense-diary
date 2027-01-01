<?php

namespace App\Actions\Category;

use App\Models\Category;
use App\Models\Household;
use App\Models\User;

class SeedDefaultCategories
{
    /** [name, icon, colour, is_quick]; fixed values so seeding never depends on the palette size. */
    public const EXPENSE = [
        ['A/c to A/c', 'landmark', '#f0a64b', false],
        ['Air tickets', 'plane', '#40b8f0', false],
        ['Beauty/Fitness', 'sparkles', '#f07baf', false],
        ['Bike', 'motorbike', '#5db2e0', false],
        ['Bills/Utilities', 'receipt-text', '#ffb300', true],
        ['Books', 'library-big', '#d4c84a', false],
        ['Breakfast', 'croissant', '#f0953a', false],
        ['Bus Fare', 'bus', '#4a90e2', false],
        ['Business', 'briefcase-business', '#6b72d8', false],
        ['Cable', 'tv', '#a08ceb', false],
        ['Car', 'car', '#93c6de', false],
        ['Cash Spend', 'wallet', '#5ccb9f', false],
        ['CC Bill Payment', 'credit-card', '#6ab0f0', false],
        ['Cigarettes', 'cigarette', '#e07b7b', false],
        ['Clothes', 'shirt', '#a4aef0', false],
        ['Coffee', 'coffee', '#c0604a', false],
        ['Cookies', 'cookie', '#d1a594', false],
        ['Courier', 'package', '#8dbf98', false],
        ['Cycle', 'bike', '#8fa4b8', false],
        ['Daily Care', 'heart', '#3ddc97', false],
        ['Debit Card', 'circle', '#f97316', false],
        ['Dining', 'utensils-crossed', '#4caf50', false],
        ['Dinner', 'concierge-bell', '#22b14c', false],
        ['Disco', 'disc-3', '#f47b5a', false],
        ['Donation', 'hand-heart', '#c2bcb0', false],
        ['Drinks', 'beer', '#f26b5b', false],
        ['Education', 'graduation-cap', '#ffc800', true],
        ['Electricity', 'zap', '#a0b8da', false],
        ['Electronics', 'plug', '#ff8f00', false],
        ['EMI', 'percent', '#a5b6d1', false],
        ['Entertainment', 'popcorn', '#f05a6e', false],
        ['Fast Food', 'sandwich', '#6dd42a', false],
        ['Finance', 'indian-rupee', '#3c9ad8', false],
        ['Flowers', 'flower-2', '#c69cf0', false],
        ['Food & Drinks', 'utensils', '#ff9800', true],
        ['Fruits', 'apple', '#2ecc40', true],
        ['Games', 'gamepad-2', '#4ba8e8', false],
        ['Gas Cylinder', 'lpg-cylinder', '#e2e02a', true],
        ['Gifts', 'gift', '#f48a9b', false],
        ['Gold', 'coins', '#ffc83d', false],
        ['Grocery', 'shopping-cart', '#7cb342', true],
        ['Gym', 'dumbbell', '#2dcca7', false],
        ['Health', 'cross', '#3ddbb0', true],
        ['Hotel', 'hotel', '#d483de', false],
        ['Household', 'house', '#4cd964', false],
        ['Ice-cream', 'ice-cream-cone', '#b388ff', false],
        ['IMPS', 'landmark', '#a0dde6', false],
        ['Insurance', 'umbrella', '#00b4d8', false],
        ['Interest', 'percent', '#94aecf', false],
        ['Investments', 'chart-no-axes-combined', '#cfc224', false],
        ['Jewellery', 'gem', '#ffd54f', false],
        ['Kids', 'baby', '#5bb8f0', false],
        ['Loan', 'hand-coins', '#3fa9f5', true],
        ['Lunch', 'utensils', '#1fbf4f', false],
        ['Maid/Driver', 'user-round', '#b59e92', false],
        ['Maintenance', 'wrench', '#b5988c', false],
        ['Medical', 'pill', '#f0444a', false],
        ['Milk', 'milk', '#10b981', true],
        ['Miscellaneous', 'shapes', '#bfa8cc', false],
        ['Mobile', 'smartphone', '#e97585', false],
        ['Music', 'music', '#f0485f', false],
        ['Mutual Funds', 'sprout', '#d8d424', false],
        ['NetBanking', 'circle', '#f43f5e', false],
        ['Office', 'building', '#c3bccf', false],
        ['Online Transfer', 'circle', '#a855f7', false],
        ['Others', 'ellipsis', '#c2b8cc', true],
        ['Pastries', 'cake-slice', '#ee6e73', false],
        ['Personal Care', 'heart-handshake', '#f17bb0', false],
        ['Pets', 'paw-print', '#c99af0', false],
        ['Post Office', 'mail', '#e96a5a', false],
        ['Prepaid Wallet', 'wallet-cards', '#cfc85e', false],
        ['Printing/Scanning', 'printer', '#9e9aa0', false],
        ['Pub', 'wine', '#f2607a', false],
        ['Rent/Mortgage', 'house', '#7acb3a', false],
        ['Salon', 'scissors', '#5d9ce6', true],
        ['Savings', 'piggy-bank', '#79b85b', false],
        ['Shoes', 'footprints', '#d8d3b8', false],
        ['Shopping', 'shopping-bag', '#f6546a', true],
        ['Spa', 'flower', '#ffc16b', false],
        ['Stationery', 'pencil-ruler', '#e3d56a', true],
        ['Stocks', 'chart-candlestick', '#28c6b5', false],
        ['Tax', 'file-text', '#8ec2ea', false],
        ['Taxi', 'car-taxi-front', '#e2d81e', false],
        ['Toys', 'toy-brick', '#f77fae', false],
        ['Transport', 'bus-front', '#ee8a4e', false],
        ['Travel', 'luggage', '#3cb8f5', false],
        ['Unknown', 'circle', '#f97316', false],
        ['UPI', 'smartphone-nfc', '#96dcd8', false],
        ['Vacation', 'tree-palm', '#14c6c6', false],
        ['Vegetables', 'carrot', '#6366f1', true],
        ['Water', 'droplet', '#3d9af0', false],
    ];

    public const INCOME = [
        ['Business', 'briefcase', '#3b82f6', true],
        ['Fruits', 'circle', '#06b6d4', false],
        ['Gifts Received', 'gift', '#d946ef', true],
        ['Grocery', 'circle', '#3b82f6', false],
        ['IMPS', 'circle', '#ec4899', false],
        ['Interest', 'percent', '#14b8a6', true],
        ['Loan', 'circle', '#78716c', false],
        ['Mutual Funds', 'circle', '#22c55e', false],
        ['NetBanking', 'circle', '#f43f5e', false],
        ['Online Transfer', 'circle', '#a855f7', false],
        ['Others', 'ellipsis', '#6366f1', true],
        ['Refund', 'rotate-ccw', '#06b6d4', true],
        ['Rent', 'circle', '#6366f1', false],
        ['Salary', 'banknote', '#22c55e', true],
        ['Udhar', 'circle', '#a855f7', false],
        ['Unknown', 'circle', '#f97316', false],
        ['UPI', 'circle', '#f59e0b', false],
        ['Vegetables', 'circle', '#6366f1', false],
    ];

    /** Personal categories for a user, or family categories for a household. */
    public function handle(User|Household $owner): void
    {
        $ownerColumn = $owner instanceof User ? 'user_id' : 'household_id';
        foreach (['expense' => self::EXPENSE, 'income' => self::INCOME] as $type => $rows) {
            foreach ($rows as [$name, $icon, $color, $quick]) {
                Category::create([
                    $ownerColumn => $owner->id, 'name' => $name, 'type' => $type, 'icon' => $icon,
                    'color' => $color, 'is_quick' => $quick,
                ]);
            }
        }
    }
}
