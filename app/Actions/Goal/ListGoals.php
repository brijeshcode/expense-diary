<?php

namespace App\Actions\Goal;

use App\Models\Goal;
use App\Models\User;
use Illuminate\Support\Collection;

class ListGoals
{
    /** Goals of a scope with saved total, progress and monthly need attached; one query for the sums. */
    public function handle(User $user, string $scope, bool $archived = false, ?int $limit = null): Collection
    {
        $goals = Goal::query()->inScope($user, $scope)->where('archived', $archived)
            ->withSum('contributions as saved_sum', 'amount')->orderBy('created_at')->orderBy('id')
            ->when($limit, fn ($q) => $q->limit($limit))->get();

        return $goals->each(function (Goal $g) {
            $g->savedAmount = (int) $g->saved_sum;
            $g->bp = Goal::progressBp($g->savedAmount, $g->target_amount);
            $g->perMonth = Goal::neededPerMonth($g->savedAmount, $g->target_amount, $g->target_date);
        });
    }
}
