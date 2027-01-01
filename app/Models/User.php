<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'pin_hash'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $attributes = ['accounts_enabled' => true, 'income_enabled' => true, 'bills_enabled' => true, 'goals_enabled' => true, 'home_scope' => 'personal'];

    public function households(): BelongsToMany
    {
        return $this->belongsToMany(Household::class)->withPivot('role', 'joined_at');
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class);
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    // v1: at most one household per user.
    public function household(): ?Household
    {
        return $this->households()->first();
    }

    /** Who holds the budget and categories for a scope: the user (personal) or their household (family, may be null). */
    public function holderFor(string $scope): User|Household|null
    {
        return $scope === 'family' ? $this->household() : $this;
    }

    public function homeRoute(): string
    {
        return $this->home_scope === 'family' && $this->household() ? 'family.dashboard' : 'dashboard';
    }

    public function isMemberOf(Household $household): bool
    {
        return $this->households()->whereKey($household->id)->exists();
    }

    public function isOwnerOf(Household $household): bool
    {
        return $this->households()->whereKey($household->id)->wherePivot('role', 'owner')->exists();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'monthly_budget' => 'integer',
            'accounts_enabled' => 'boolean',
            'income_enabled' => 'boolean',
            'bills_enabled' => 'boolean',
            'goals_enabled' => 'boolean',
        ];
    }
}
