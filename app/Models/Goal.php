<?php

namespace App\Models;

use App\Models\Concerns\HeldByUserOrHousehold;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Goal extends Model
{
    use HeldByUserOrHousehold;

    protected $fillable = ['user_id', 'household_id', 'name', 'target_amount', 'target_date', 'icon', 'color', 'archived'];

    protected function casts(): array
    {
        return ['target_amount' => 'integer', 'archived' => 'boolean', 'target_date' => 'date'];
    }

    public function contributions(): HasMany
    {
        return $this->hasMany(GoalContribution::class);
    }

    public function savedTotal(): int
    {
        return (int) $this->contributions()->sum('amount');
    }

    /** Progress in basis points (1% = 100), clamped to 0..100%. */
    public static function progressBp(int $saved, int $target): int
    {
        return min(10000, max(0, Money::basisPoints($saved, $target)));
    }

    /** ceil(remaining / months left), at least 1 month. Null with no target date or once reached. */
    public static function neededPerMonth(int $saved, int $target, ?CarbonInterface $targetDate, ?CarbonInterface $today = null): ?int
    {
        $remaining = $target - $saved;
        if (! $targetDate || $remaining <= 0) {
            return null;
        }
        $from = ($today ?? now())->copy()->startOfMonth();
        $months = max(1, (int) $from->diffInMonths($targetDate->copy()->startOfMonth(), false));

        return intdiv($remaining + $months - 1, $months);
    }
}
