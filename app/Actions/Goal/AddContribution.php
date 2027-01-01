<?php

namespace App\Actions\Goal;

use App\Models\Goal;
use App\Models\GoalContribution;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AddContribution
{
    /** $amount is signed paise: negative withdraws, but never more than is saved. */
    public function handle(User $user, Goal $goal, int $amount, string $date, ?string $note): GoalContribution
    {
        if (! $goal->canBeManagedBy($user)) {
            throw ValidationException::withMessages(['goal' => 'You cannot change this goal.']);
        }
        if ($amount === 0) {
            throw ValidationException::withMessages(['amount' => 'Enter an amount.']);
        }

        return DB::transaction(function () use ($user, $goal, $amount, $date, $note) {
            if ($amount < 0 && -$amount > $goal->contributions()->lockForUpdate()->sum('amount')) {
                throw ValidationException::withMessages(['amount' => 'You cannot withdraw more than is saved.']);
            }

            return $goal->contributions()->create(['amount' => $amount, 'date' => $date, 'note' => $note, 'added_by' => $user->id]);
        });
    }
}
