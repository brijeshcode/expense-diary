<?php

namespace App\Actions\Dashboard;

use App\Actions\Bill\DueBills;
use App\Actions\Goal\ListGoals;
use App\Enums\TransactionType;
use App\Models\CategoryBudget;
use App\Models\Household;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Money;
use App\Support\Period;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

class BuildDashboard
{
    public function __construct(private PeriodSpend $series, private SpendAreas $areas, private MonthlyTotals $totals, private DueBills $bills, private ListGoals $goals) {}

    /**
     * Everything the dashboard shows for a scope ("personal" or "family") and month. Money is paise;
     * shares are basis points (1% = 100) from integer math.
     */
    public function handle(User $user, string $scope, CarbonInterface $month, string $bars = '6'): array
    {
        $holder = $user->holderFor($scope);
        $expenses = fn () => Transaction::query()->inScope($user, $scope)->where('type', TransactionType::Expense);

        $totals = $this->totals->period($user, $scope, Period::month($month));
        $spent = $totals['expense'];
        $budget = $holder?->monthly_budget;

        return [
            'spent' => $spent,
            'budget' => $budget,
            'left' => $budget === null ? null : $budget - $spent,
            'over' => $budget !== null && $spent > $budget,
            'ringBp' => $budget ? min(10000, Money::basisPoints($spent, $budget)) : 0,
            'daysLeft' => $this->daysLeft($month),
            'income' => $totals['income'],
            'balance' => $scope === 'personal' && $user->accounts_enabled
                ? $user->accounts()->where('archived', false)->get()->sum(fn ($a) => $a->balance())
                : null,
            'series' => $this->series->handle($user, $scope, $this->trendEnd($month, $bars), $bars),
            'latest' => Transaction::query()->inScope($user, $scope)->inMonth($month)
                ->with(['category', 'account', 'toAccount', 'creator'])
                ->orderByDesc('date')->orderByDesc('id')->limit(5)->get(),
            'areas' => $this->areas->handle($user, $scope, Period::month($month), $spent),
            'alerts' => $holder ? $this->alerts($holder, $expenses(), $month) : [],
            'billsDue' => $this->bills->thisMonth($user, $scope),
            'upcomingBills' => $holder ? $this->bills->active($user, $scope)->take(3) : collect(),
            'topGoals' => $holder ? $this->goals->handle($user, $scope, false, 3) : collect(),
            'members' => $scope === 'family' && $holder ? $this->members($holder, $expenses(), $month, $spent) : [],
        ];
    }

    /** The trend ends at the current month so later months stay visible; at $month when that falls outside the range (or is in the future). */
    private function trendEnd(CarbonInterface $month, string $bars): Period
    {
        $selected = Period::month($month);
        $now = Period::month(now());
        $fits = $selected->from <= $now->from && ($bars === 'all' || $now->countSince($selected->from) <= (int) $bars);

        return $fits ? $now : $selected;
    }

    /** Whole days left in the month, today included: past month 0, current month counts down, future month is the full month. */
    public function daysLeft(CarbonInterface $month, ?CarbonInterface $today = null): int
    {
        $today ??= now();
        $month = $month->copy()->startOfMonth();
        $current = $today->copy()->startOfMonth();

        return match (true) {
            $month->lt($current) => 0,
            $month->gt($current) => $month->daysInMonth,
            default => $month->daysInMonth - $today->day + 1,
        };
    }

    /** Categories at >= 80% (amber) or >= 100% (red) of their budget this month. */
    private function alerts(User|Household $holder, Builder $expenses, CarbonInterface $month): array
    {
        $budgets = CategoryBudget::with('category')->whereIn('category_id', $holder->categories()->select('id'))->get();
        $spent = (clone $expenses)->inMonth($month)->whereIn('category_id', $budgets->pluck('category_id'))
            ->selectRaw('category_id, sum(amount) as total')->groupBy('category_id')->pluck('total', 'category_id');

        return $budgets->map(function ($b) use ($spent) {
            $s = (int) ($spent[$b->category_id] ?? 0);

            return [
                'category' => $b->category, 'spent' => $s, 'budget' => $b->amount,
                'level' => $s >= $b->amount ? 'red' : ($s * 100 >= $b->amount * 80 ? 'amber' : null),
            ];
        })->filter(fn ($a) => $a['level'])
            ->sortByDesc(fn ($a) => Money::basisPoints($a['spent'], $a['budget']))->values()->all();
    }

    /** Family spend per member for the month (every member listed, biggest first). */
    private function members(User|Household $household, Builder $expenses, CarbonInterface $month, int $spent): array
    {
        $by = (clone $expenses)->inMonth($month)->selectRaw('created_by, sum(amount) as total')->groupBy('created_by')->pluck('total', 'created_by');

        return $household->users->map(fn ($u) => [
            'name' => $u->name,
            'amount' => (int) ($by[$u->id] ?? 0),
            'percent' => Money::percent((int) ($by[$u->id] ?? 0), $spent),
        ])->sortByDesc('amount')->values()->all();
    }
}
