<?php

namespace App\Models;

use App\Models\Concerns\HeldByUserOrHousehold;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bill extends Model
{
    use HeldByUserOrHousehold;

    protected $fillable = [
        'user_id', 'household_id', 'name', 'amount', 'category_id', 'account_id', 'frequency',
        'due_day', 'start_date', 'end_date', 'next_due_on', 'active', 'note',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer', 'due_day' => 'integer', 'active' => 'boolean',
            'start_date' => 'date', 'end_date' => 'date', 'next_due_on' => 'date',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(BillPayment::class);
    }

    /** overdue | soon (within 7 days, today included) | upcoming */
    public function status(?CarbonInterface $today = null): string
    {
        $today = ($today ?? now())->copy()->startOfDay();
        $due = $this->next_due_on->copy()->startOfDay();

        return match (true) {
            $due->lt($today) => 'overdue',
            $due->lte($today->copy()->addDays(7)) => 'soon',
            default => 'upcoming',
        };
    }

    /** The due date after $due: same due_day, clamped to the month length. Null for one-off bills. */
    public static function nextAfter(CarbonInterface $due, string $frequency, int $dueDay): ?CarbonInterface
    {
        $step = ['monthly' => 1, 'quarterly' => 3, 'yearly' => 12][$frequency] ?? null;
        if ($step === null) {
            return null;
        }
        $month = $due->copy()->startOfMonth()->addMonthsNoOverflow($step);

        return $month->day(min($dueDay, $month->daysInMonth));
    }
}
