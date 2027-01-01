<?php

namespace App\Actions\Category;

use App\Models\Category;
use App\Models\Household;
use App\Models\User;

class SeedDefaultCategories
{
    /** [name, icon, colour]; colours are fixed so seeding never depends on the palette size. */
    public const EXPENSE = [
        ['A/c to A/c', 'landmark', '#f0a64b'],
        ['Air tickets', 'plane', '#40b8f0'],
        ['Beauty/Fitness', 'sparkles', '#f07baf'],
        ['Bike', 'motorbike', '#5db2e0'],
        ['Bills/Utilities', 'receipt-text', '#ffb300'],
        ['Books', 'library-big', '#d4c84a'],
        ['Breakfast', 'croissant', '#f0953a'],
        ['Bus Fare', 'bus', '#4a90e2'],
        ['Business', 'briefcase-business', '#6b72d8'],
        ['Cable', 'tv', '#a08ceb'],
        ['Car', 'car', '#93c6de'],
        ['Cash Spend', 'wallet', '#5ccb9f'],
        ['CC Bill Payment', 'credit-card', '#6ab0f0'],
        ['Cigarettes', 'cigarette', '#e07b7b'],
        ['Clothes', 'shirt', '#a4aef0'],
        ['Coffee', 'coffee', '#c0604a'],
        ['Cookies', 'cookie', '#d1a594'],
        ['Courier', 'package', '#8dbf98'],
        ['Cycle', 'bike', '#8fa4b8'],
        ['Daily Care', 'heart', '#3ddc97'],
        ['Dining', 'utensils-crossed', '#4caf50'],
        ['Dinner', 'concierge-bell', '#22b14c'],
        ['Disco', 'disc-3', '#f47b5a'],
        ['Donation', 'hand-heart', '#c2bcb0'],
        ['Drinks', 'beer', '#f26b5b'],
        ['Education', 'graduation-cap', '#ffc800'],
        ['Electricity', 'zap', '#a0b8da'],
        ['Electronics', 'plug', '#ff8f00'],
        ['EMI', 'percent', '#a5b6d1'],
        ['Entertainment', 'popcorn', '#f05a6e'],
        ['Fast Food', 'sandwich', '#6dd42a'],
        ['Finance', 'indian-rupee', '#3c9ad8'],
        ['Flowers', 'flower-2', '#c69cf0'],
        ['Food & Drinks', 'utensils', '#ff9800'],
        ['Fruits', 'apple', '#2ecc40'],
        ['Games', 'gamepad-2', '#4ba8e8'],
        ['Gas Cylinder', 'lpg-cylinder', '#e2e02a'],
        ['Gifts', 'gift', '#f48a9b'],
        ['Gold', 'coins', '#ffc83d'],
        ['Grocery', 'shopping-cart', '#7cb342'],
        ['Gym', 'dumbbell', '#2dcca7'],
        ['Health', 'cross', '#3ddbb0'],
        ['Hotel', 'hotel', '#d483de'],
        ['Household', 'house', '#4cd964'],
        ['Ice-cream', 'ice-cream-cone', '#b388ff'],
        ['IMPS', 'landmark', '#a0dde6'],
        ['Insurance', 'umbrella', '#00b4d8'],
        ['Interest', 'percent', '#94aecf'],
        ['Investments', 'chart-no-axes-combined', '#cfc224'],
        ['Jewellery', 'gem', '#ffd54f'],
        ['Kids', 'baby', '#5bb8f0'],
        ['Loan', 'hand-coins', '#3fa9f5'],
        ['Lunch', 'utensils', '#1fbf4f'],
        ['Maid/Driver', 'user-round', '#b59e92'],
        ['Maintenance', 'wrench', '#b5988c'],
        ['Medical', 'pill', '#f0444a'],
        ['Miscellaneous', 'shapes', '#bfa8cc'],
        ['Mobile', 'smartphone', '#e97585'],
        ['Music', 'music', '#f0485f'],
        ['Mutual Funds', 'sprout', '#d8d424'],
        ['Office', 'building', '#c3bccf'],
        ['Others', 'ellipsis', '#c2b8cc'],
        ['Pastries', 'cake-slice', '#ee6e73'],
        ['Personal Care', 'heart-handshake', '#f17bb0'],
        ['Pets', 'paw-print', '#c99af0'],
        ['Post Office', 'mail', '#e96a5a'],
        ['Prepaid Wallet', 'wallet-cards', '#cfc85e'],
        ['Printing/Scanning', 'printer', '#9e9aa0'],
        ['Pub', 'wine', '#f2607a'],
        ['Rent/Mortgage', 'house', '#7acb3a'],
        ['Salon', 'scissors', '#5d9ce6'],
        ['Savings', 'piggy-bank', '#79b85b'],
        ['Shoes', 'footprints', '#d8d3b8'],
        ['Shopping', 'shopping-bag', '#f6546a'],
        ['Spa', 'flower', '#ffc16b'],
        ['Stationery', 'pencil-ruler', '#e3d56a'],
        ['Stocks', 'chart-candlestick', '#28c6b5'],
        ['Tax', 'file-text', '#8ec2ea'],
        ['Taxi', 'car-taxi-front', '#e2d81e'],
        ['Toys', 'toy-brick', '#f77fae'],
        ['Transport', 'bus-front', '#ee8a4e'],
        ['Travel', 'luggage', '#3cb8f5'],
        ['UPI', 'smartphone-nfc', '#96dcd8'],
        ['Vacation', 'tree-palm', '#14c6c6'],
        ['Water', 'droplet', '#3d9af0'],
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
