<?php

namespace App\Actions\Dashboard;

use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;

class DailySpend
{
    /** "12m" (default) or a calendar year; anything else becomes "12m". */
    public static function range(mixed $value): string
    {
        return is_string($value) && preg_match('/^\d{4}$/', $value) ? $value : '12m';
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} first and last day shown */
    public static function bounds(string $heat): array
    {
        if ($heat !== '12m') {
            return [CarbonImmutable::create((int) $heat)->startOfYear(), CarbonImmutable::create((int) $heat)->endOfYear()->startOfDay()];
        }
        $today = CarbonImmutable::today();

        return [$today->subYear()->addDay(), $today];
    }

    /**
     * Expense total (paise) per day, keyed by Y-m-d; days without spending are absent.
     *
     * @return array<string, int>
     */
    public function handle(User $user, string $scope, string $heat = '12m'): array
    {
        [$from, $to] = self::bounds($heat);

        return Transaction::query()->inScope($user, $scope)
            ->where('type', 'expense')
            ->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)
            ->selectRaw('date, sum(amount) as total')->groupBy('date')
            ->toBase()->get()
            ->mapWithKeys(fn ($r) => [CarbonImmutable::parse($r->date)->toDateString() => (int) $r->total])
            ->all();
    }
}
