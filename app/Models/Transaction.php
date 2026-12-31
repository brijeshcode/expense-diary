<?php

namespace App\Models;

use App\Enums\TransactionScope;
use App\Enums\TransactionType;
use App\Support\Period;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'type', 'scope', 'amount', 'date', 'account_id', 'to_account_id',
        'category_id', 'household_id', 'created_by', 'description', 'note', 'import_hash',
    ];

    protected function casts(): array
    {
        return [
            'type' => TransactionType::class,
            'scope' => TransactionScope::class,
            'amount' => 'integer',
            'date' => 'date',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function toAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'to_account_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopePersonalOf(Builder $query, User $user): void
    {
        $query->where('scope', TransactionScope::Personal)->where('created_by', $user->id);
    }

    public function scopeFamilyOf(Builder $query, Household $household): void
    {
        $query->where('scope', TransactionScope::Family)->where('household_id', $household->id);
    }

    // Personal = the user's own; family = their household's (none if they have no household).
    public function scopeInScope(Builder $query, User $user, string $scope): void
    {
        if ($scope === 'family') {
            $household = $user->household();
            $household ? $query->familyOf($household) : $query->whereRaw('1 = 0');
        } else {
            $query->personalOf($user);
        }
    }

    public function scopeInMonth(Builder $query, CarbonInterface $month): void
    {
        $query->whereDate('date', '>=', $month->copy()->startOfMonth())->whereDate('date', '<=', $month->copy()->endOfMonth());
    }

    public function scopeInPeriod(Builder $query, Period $period): void
    {
        $query->whereDate('date', '>=', $period->from)->whereDate('date', '<=', $period->to);
    }
}
