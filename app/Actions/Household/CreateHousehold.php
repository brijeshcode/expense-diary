<?php

namespace App\Actions\Household;

use App\Models\Household;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateHousehold
{
    public function handle(User $user, string $name): Household
    {
        if ($user->household()) {
            throw ValidationException::withMessages(['name' => 'You already belong to a family group.']);
        }

        return DB::transaction(function () use ($user, $name) {
            $household = Household::create([
                'name' => $name,
                'invite_code' => Household::newInviteCode(),
                'created_by' => $user->id,
            ]);
            $household->users()->attach($user, ['role' => 'owner', 'joined_at' => now()]);

            return $household;
        });
    }
}
