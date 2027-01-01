<?php

namespace App\Actions\Account;

use App\Models\Account;
use App\Models\Transaction;
use Illuminate\Validation\ValidationException;

class DeleteAccount
{
    public function handle(Account $account): void
    {
        $inUse = $account->transactions()->exists() || Transaction::where('to_account_id', $account->id)->exists();
        if ($inUse) {
            throw ValidationException::withMessages(['account' => 'This account has transactions. Archive it instead.']);
        }

        $account->delete();
    }
}
