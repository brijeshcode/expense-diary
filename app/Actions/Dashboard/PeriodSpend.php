<?php

namespace App\Actions\Dashboard;

use App\Models\User;
use App\Support\Period;

class PeriodSpend
{
    public const RANGES = ['6', '12', '24', 'all'];

    public function __construct(private MonthlyTotals $totals) {}

    /** Anything but 6|12|24|all becomes 6. */
    public static function range(mixed $value): string
    {
        return in_array($value, self::RANGES, true) ? $value : '6';
    }

    /**
     * Expense totals (paise) for the last $bars periods ending at $selected (or back to the holder's first transaction
     * for 'all'), oldest first, zero periods included. With $categoryId only that category's expenses count.
     *
     * @return list<array{period: Period, label: string, total: int}>
     */
    public function handle(User $user, string $scope, Period $selected, string $bars = '6', ?int $categoryId = null): array
    {
        $count = (int) $bars;
        if ($bars === 'all') {
            $span = $this->totals->span($user, $scope);
            $count = $span ? $selected->countSince($span[0]) : 1;
        }
        $periods = $selected->series($count);

        return array_map(fn (Period $p, array $t) => [
            'period' => $p,
            'label' => $p->label(),
            'total' => $categoryId === null ? $t['expense'] : ($t['cat'][$categoryId] ?? 0),
        ], $periods, $this->totals->series($user, $scope, $periods));
    }
}
