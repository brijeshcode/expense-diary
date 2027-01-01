<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

// Rows owned by a user (personal) or a household (family).
trait HeldByUserOrHousehold
{
    public function isFamily(): bool
    {
        return $this->household_id !== null;
    }

    public function scopeInScope(Builder $query, User $user, string $scope): void
    {
        if ($scope === 'family') {
            $household = $user->household();
            $household ? $query->where('household_id', $household->id) : $query->whereRaw('1 = 0');
        } else {
            $query->where('user_id', $user->id);
        }
    }

    // Personal: the owner. Family: any current member.
    public function canBeManagedBy(User $user): bool
    {
        return $this->isFamily()
            ? $user->households()->whereKey($this->household_id)->exists()
            : $this->user_id === $user->id;
    }
}
