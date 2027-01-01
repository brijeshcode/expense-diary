<?php

namespace App\Actions\Bill;

use App\Models\Account;
use App\Models\Bill;
use App\Models\Category;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class SaveBill
{
    /**
     * Create or update a bill for a scope. The holder comes from the user's membership, the category must
     * be an expense category of that scope, the account (personal only) the user's own active one.
     * Family bills never store an account: the payer picks theirs at pay time.
     *
     * @param  array{name:string,amount:int,category_id:int,account_id?:?int,frequency:string,start_date:string,end_date?:?string,note?:?string,active?:bool}  $data
     */
    public function handle(User $user, string $scope, array $data, ?Bill $bill = null): Bill
    {
        $holder = $user->holderFor($scope) ?? throw ValidationException::withMessages(['scope' => 'Join a family group first.']);
        $category = Category::find($data['category_id']);
        if (! $category || $category->type->value !== 'expense' || ! $this->inScope($category, $scope, $holder->id)) {
            throw ValidationException::withMessages(['category_id' => 'Choose an expense category of this scope.']);
        }

        $accountId = $scope === 'personal' ? ($user->accounts_enabled ? ($data['account_id'] ?? null) : $bill?->account_id) : null;
        if ($user->accounts_enabled && $accountId && ! Account::whereKey($accountId)->where('user_id', $user->id)->where('archived', false)->exists()) {
            throw ValidationException::withMessages(['account_id' => 'Choose one of your own active accounts.']);
        }

        $start = Carbon::parse($data['start_date'])->startOfDay();
        $end = filled($data['end_date'] ?? null) ? Carbon::parse($data['end_date'])->startOfDay() : null;
        if ($data['frequency'] === 'once') {
            $end = null;
        }
        if ($end && $end->lt($start)) {
            throw ValidationException::withMessages(['end_date' => 'End date must be on or after the start date.']);
        }

        $fields = [
            'name' => trim($data['name']), 'amount' => $data['amount'], 'category_id' => $category->id, 'account_id' => $accountId,
            'frequency' => $data['frequency'], 'due_day' => $start->day, 'start_date' => $start, 'end_date' => $end,
            'note' => $data['note'] ?? null,
        ];

        if (! $bill) {
            return Bill::create($fields + [
                'user_id' => $scope === 'personal' ? $user->id : null,
                'household_id' => $scope === 'family' ? $holder->id : null,
                'next_due_on' => $start, 'active' => true,
            ]);
        }

        // Moving the start date restarts the schedule.
        if (! $bill->start_date->equalTo($start)) {
            $fields['next_due_on'] = $start;
            $fields['active'] = true;
        }
        $bill->update($fields);

        return $bill;
    }

    private function inScope(Category $category, string $scope, int $holderId): bool
    {
        return $scope === 'family' ? $category->household_id === $holderId : $category->user_id === $holderId;
    }
}
