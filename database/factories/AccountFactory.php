<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class AccountFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->word().' account',
            'type' => 'bank',
            'opening_balance' => 0,
            'icon' => 'landmark',
            'color' => '#3b82f6',
        ];
    }
}
