<?php

namespace App\Actions\Bill;

use App\Models\Bill;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class DueBills
{
    /** Active bills of a scope, soonest first. */
    public function active(User $user, string $scope): Collection
    {
        return Bill::query()->inScope($user, $scope)->where('active', true)->with('category')
            ->orderBy('next_due_on')->orderBy('id')->get();
    }

    /** Unpaid bills due by the end of $today's month (overdue included): count, total paise, any overdue. */
    public function thisMonth(User $user, string $scope, ?CarbonInterface $today = null): array
    {
        $today ??= now();
        $bills = Bill::query()->inScope($user, $scope)->where('active', true)
            ->whereDate('next_due_on', '<=', $today->copy()->endOfMonth())->get();

        return [
            'count' => $bills->count(),
            'total' => (int) $bills->sum('amount'),
            'overdue' => $bills->contains(fn (Bill $b) => $b->status($today) === 'overdue'),
        ];
    }
}
