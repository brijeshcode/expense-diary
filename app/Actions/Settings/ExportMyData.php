<?php

namespace App\Actions\Settings;

use App\Actions\Transaction\ExportTransactions;
use App\Models\Bill;
use App\Models\CategoryBudget;
use App\Models\Goal;
use App\Models\User;
use App\Support\Money;
use App\Support\Period;
use ZipArchive;

class ExportMyData
{
    public function __construct(private ExportTransactions $transactions) {}

    /** Builds a ZIP of CSVs with everything the user owns (plus their household's data when a member). Returns the temp file path. */
    public function handle(User $user): string
    {
        $path = tempnam(sys_get_temp_dir(), 'mm-export');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);

        $scopes = ['personal' => '', 'family' => 'family-'];
        foreach ($scopes as $scope => $prefix) {
            if ($scope === 'family' && ! $user->household()) {
                continue;
            }
            $holder = $user->holderFor($scope);
            $categories = $holder->categories()->orderBy('name')->get();

            $this->add($zip, "{$prefix}transactions.csv", iterator_to_array($this->transactions->rows($user, $scope, Period::all())));
            $this->add($zip, "{$prefix}categories.csv", array_merge([['Name', 'Type', 'Icon', 'Color', 'Quick']], $categories->map(fn ($c) => [$c->name, $c->type->value, $c->icon, $c->color, $c->is_quick ? 'yes' : 'no'])->all()));

            $budgets = CategoryBudget::whereIn('category_id', $categories->pluck('id'))->get()->keyBy('category_id');
            $rows = [['Category', 'Monthly budget']];
            if ($holder->monthly_budget !== null) {
                $rows[] = ['Overall', Money::toInput($holder->monthly_budget)];
            }
            foreach ($categories as $c) {
                if ($b = $budgets->get($c->id)) {
                    $rows[] = [$c->name, Money::toInput($b->amount)];
                }
            }
            $this->add($zip, "{$prefix}budgets.csv", $rows);

            $bills = Bill::query()->inScope($user, $scope)->with('category')->orderBy('name')->get();
            $this->add($zip, "{$prefix}bills.csv", array_merge([['Name', 'Amount', 'Category', 'Frequency', 'Next due', 'Active', 'Note']],
                $bills->map(fn ($b) => [$b->name, Money::toInput($b->amount), $b->category?->name, $b->frequency, $b->next_due_on->toDateString(), $b->active ? 'yes' : 'no', $b->note])->all()));

            $goals = Goal::query()->inScope($user, $scope)->withSum('contributions', 'amount')->orderBy('name')->get();
            $this->add($zip, "{$prefix}goals.csv", array_merge([['Name', 'Target', 'Saved', 'Target date', 'Archived']],
                $goals->map(fn ($g) => [$g->name, Money::toInput($g->target_amount), Money::toInput((int) $g->contributions_sum_amount), $g->target_date?->toDateString(), $g->archived ? 'yes' : 'no'])->all()));
        }

        $accounts = $user->accounts()->orderBy('name')->get();
        $this->add($zip, 'accounts.csv', array_merge([['Name', 'Type', 'Opening balance', 'Archived']],
            $accounts->map(fn ($a) => [$a->name, $a->type->value, Money::toInput($a->opening_balance), $a->archived ? 'yes' : 'no'])->all()));

        $zip->close();

        return $path;
    }

    private function add(ZipArchive $zip, string $name, array $rows): void
    {
        $out = fopen('php://temp', 'w+');
        foreach ($rows as $row) {
            fputcsv($out, array_map(fn ($v) => is_string($v) ? ExportTransactions::safe($v) : $v, array_values($row)), ',', '"', '');
        }
        rewind($out);
        $zip->addFromString($name, stream_get_contents($out));
        fclose($out);
    }
}
