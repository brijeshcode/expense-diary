<?php

namespace App\Actions\Transaction;

use App\Enums\TransactionScope;
use App\Enums\TransactionType;
use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class SaveTransaction
{
    /**
     * Create or update. Every id from the client is re-checked against the user here:
     * accounts must be the user's own, the household comes from membership, and the
     * category must belong to the scope (personal -> the user, family -> the household).
     *
     * @param  array{type:string,scope:string,amount:int,date:string,account_id?:?int,to_account_id?:?int,category_id?:?int,description?:?string,note?:?string}  $data
     */
    public function handle(User $user, array $data, ?Transaction $transaction = null): Transaction
    {
        $type = TransactionType::from($data['type']);
        $scope = TransactionScope::from($data['scope']);

        if ($data['amount'] <= 0) {
            $this->fail('amount', 'Amount must be greater than zero.');
        }
        // Accounts switched off: no transfers, and the client's account is ignored (an edit keeps the link it already had).
        if (! $user->accounts_enabled && $type === TransactionType::Transfer) {
            $this->fail('type', 'Transfers need accounts. Enable accounts in Settings.');
        }
        if (! $user->income_enabled && $type === TransactionType::Income) {
            $this->fail('type', 'Income is turned off. Enable it in Settings.');
        }
        $accountId = $user->accounts_enabled ? ($data['account_id'] ?? null) : $transaction?->account_id;
        if ($user->accounts_enabled && $type === TransactionType::Transfer && ! $accountId) {
            $this->fail('account_id', 'Choose one of your own accounts.');
        }
        if ($user->accounts_enabled && $accountId && ! $this->ownsAccount($user, $accountId, $transaction === null)) {
            $this->fail('account_id', 'Choose one of your own active accounts.');
        }

        $fields = [
            'type' => $type, 'scope' => $scope, 'amount' => $data['amount'], 'date' => $data['date'],
            'account_id' => $accountId, 'description' => filled($data['description'] ?? null) ? trim($data['description']) : null, 'note' => $data['note'] ?? null,
            'to_account_id' => null, 'category_id' => null, 'household_id' => null,
        ];

        if ($type === TransactionType::Transfer) {
            $fields['to_account_id'] = $this->transferTarget($user, $scope, $data, $accountId, $transaction === null);
        } else {
            $fields = $this->withCategoryAndHousehold($fields, $user, $scope, $type, $data['category_id'] ?? null);
        }

        if ($transaction) {
            $transaction->update($fields);

            return $transaction;
        }

        return Transaction::create($fields + ['created_by' => $user->id]);
    }

    private function transferTarget(User $user, TransactionScope $scope, array $data, ?int $accountId, bool $activeOnly): int
    {
        if ($scope !== TransactionScope::Personal) {
            $this->fail('scope', 'Transfers are personal only.');
        }
        $to = $data['to_account_id'] ?? null;
        if (! $to || ! $this->ownsAccount($user, $to, $activeOnly)) {
            $this->fail('to_account_id', 'Choose one of your own accounts to transfer to.');
        }
        if ((int) $to === (int) $accountId) {
            $this->fail('to_account_id', 'Choose a different account.');
        }

        return (int) $to;
    }

    private function withCategoryAndHousehold(array $fields, User $user, TransactionScope $scope, TransactionType $type, ?int $categoryId): array
    {
        $category = $categoryId ? Category::find($categoryId) : null;
        if (! $category || $category->type->value !== $type->value) {
            $this->fail('category_id', 'Choose a '.$type->value.' category.');
        }

        if ($scope === TransactionScope::Family) {
            $household = $user->household() ?? $this->fail('scope', 'Join a family group to add family transactions.');
            if ($category->household_id !== $household->id) {
                $this->fail('category_id', 'Choose a family category.');
            }
            $fields['household_id'] = $household->id;
        } elseif ($category->user_id !== $user->id) {
            $this->fail('category_id', 'Choose one of your personal categories.');
        }

        $fields['category_id'] = $category->id;

        return $fields;
    }

    private function ownsAccount(User $user, int $accountId, bool $activeOnly = false): bool
    {
        return Account::whereKey($accountId)->where('user_id', $user->id)
            ->when($activeOnly, fn ($q) => $q->where('archived', false))->exists();
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
