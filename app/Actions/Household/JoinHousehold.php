<?php

namespace App\Actions\Household;

use App\Models\Household;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class JoinHousehold
{
    public function handle(User $user, string $code): Household
    {
        if ($user->household()) {
            throw ValidationException::withMessages(['invite_code' => 'You already belong to a family group.']);
        }

        $household = Household::where('invite_code', strtoupper(trim($code)))->first()
            ?? throw ValidationException::withMessages(['invite_code' => 'Invalid invite code.']);

        $household->users()->attach($user, ['role' => 'member', 'joined_at' => now()]);

        return $household;
    }
}
