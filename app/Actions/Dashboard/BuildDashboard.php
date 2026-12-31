<?php

namespace App\Actions\Dashboard;

use App\Actions\Bill\DueBills;
use App\Actions\Goal\ListGoals;
use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\CategoryBudget;
use App\Models\Household;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

class BuildDashboard
{
    public function __construct(private MonthlySpend $series, private DueBills $bills, private ListGoals $goals) {}

    /**
     * Everything the dashboard shows for a scope ("personal" or "family") and month. Money is paise;
     * shares are basis points (1% = 100) from integer math.
     */
    public function handle(User $user, string $scope, CarbonInterface $month): array
    {
        $holder = $user->holderFor($scope);
        $expenses = fn () => Transaction::query()->inScope($user, $scope)->where('type', TransactionType::Expense);

        $spent = (int) $expenses()->inMonth($month)->sum('amount');
        $budget = $holder?->monthly_budget;

        return [
            'spent' => $spent,
            'budget' => $budget,
            'left' => $budget === null ? null : $budget - $spent,
            'over' => $budget !== null && $spent > $budget,
            'ringBp' => $budget ? min(10000, Money::basisPoints($spent, $budget)) : 0,
            'daysLeft' => $this->daysLeft($month),
            'balance' => $scope === 'personal'
                ? $user->accounts()->where('archived', false)->get()->sum(fn ($a) => $a->balance())
                : null,
            'series' => $this->series->handle($expenses(), $month),
            'latest' => Transaction::query()->inScope($user, $scope)->inMonth($month)
                ->with(['category', 'account', 'toAccount', 'creator'])
                ->orderByDesc('date')->orderByDesc('id')->limit(3)->get(),
            'areas' => $this->areas($expenses(), $month, $spent),
            'alerts' => $holder ? $this->alerts($holder, $expenses(), $month) : [],
            'billsDue' => $this->bills->thisMonth($user, $scope),
            'upcomingBills' => $holder ? $this->bills->active($user, $scope)->take(3) : collect(),
            'topGoals' => $holder ? $this->goals->handle($user, $scope, false, 3) : collect(),
            'members' => $scope === 'family' && $holder ? $this->members($holder, $expenses(), $month, $spent) : [],
        ];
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

    /** Spend per expense category, biggest first, with share and increase over the previous month. */
    private function areas(Builder $expenses, CarbonInterface $month, int $spent): array
    {
        $totals = fn (CarbonInterface $m) => (clone $expenses)->inMonth($m)->whereNotNull('category_id')
            ->selectRaw('category_id, sum(amount) as total')->groupBy('category_id')->pluck('total', 'category_id');
        $now = $totals($month);
        $before = $totals($month->copy()->startOfMonth()->subMonthNoOverflow());
        $categories = Category::whereIn('id', $now->keys())->get()->keyBy('id');

        return $now->sortDesc()->map(function ($total, $categoryId) use ($categories, $before, $spent) {
            $total = (int) $total;
            $prev = (int) ($before[$categoryId] ?? 0);

            return [
                'category' => $categories[$categoryId],
                'amount' => $total,
                'bp' => Money::basisPoints($total, $spent),
                'percent' => Money::percent($total, $spent),
                'moreThanLastMonth' => $total > $prev ? $total - $prev : null,
            ];
        })->values()->all();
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
