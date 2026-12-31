<?php

namespace App\Actions\Goal;

use App\Models\Goal;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class SaveGoal
{
    /** @param  array{name:string,target_amount:int,target_date?:?string,icon:string,color:string,archived?:bool}  $data */
    public function handle(User $user, string $scope, array $data, ?Goal $goal = null): Goal
    {
        $holder = $user->holderFor($scope) ?? throw ValidationException::withMessages(['scope' => 'Join a family group first.']);
        $fields = [
            'name' => trim($data['name']), 'target_amount' => $data['target_amount'], 'target_date' => ($data['target_date'] ?? null) ?: null,
            'icon' => $data['icon'], 'color' => $data['color'], 'archived' => (bool) ($data['archived'] ?? false),
        ];

        if ($goal) {
            $goal->update($fields);

            return $goal;
        }

        return Goal::create($fields + [
            'user_id' => $scope === 'personal' ? $user->id : null,
            'household_id' => $scope === 'family' ? $holder->id : null,
        ]);
    }
}
