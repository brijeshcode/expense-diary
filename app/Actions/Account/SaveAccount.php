<?php

namespace App\Actions\Account;

use App\Models\Account;
use App\Models\User;

class SaveAccount
{
    // $data['opening_balance'] is already paise. The owner is always the authenticated user.
    public function handle(User $user, array $data, ?Account $account = null): Account
    {
        $fields = [
            'name' => $data['name'],
            'type' => $data['type'],
            'opening_balance' => $data['opening_balance'],
            'icon' => $data['icon'],
            'color' => $data['color'],
            'archived' => (bool) ($data['archived'] ?? false),
        ];

        if ($account) {
            $account->update($fields);

            return $account;
        }

        return Account::create($fields + ['user_id' => $user->id]);
    }
}
