<?php

namespace App\Console\Commands;

use App\Actions\Category\SeedDefaultCategories;
use App\Models\Bill;
use App\Models\Category;
use App\Models\CategoryBudget;
use App\Models\Household;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncDefaultCategories extends Command
{
    protected $signature = 'categories:sync-defaults';

    protected $description = 'Apply default expense category names, colours and icons; move cylinder spends into Gas Cylinder (idempotent)';

    private const CYLINDER_WORDS = ['cylinder', 'cylender', 'cilinder', 'silender', 'lpg', 'indane', 'hp gas', 'bharat gas'];

    public function handle(): void
    {
        $n = ['renamed' => 0, 'merged' => 0, 'styled' => 0, 'moved' => 0];

        DB::transaction(function () use (&$n) {
            foreach ([...User::all(), ...Household::all()] as $holder) {
                $this->syncHolder($holder, $n);
            }
        });

        $this->info("Renamed Gas -> Gas Cylinder: {$n['renamed']}");
        $this->info("Merged Gas into existing Gas Cylinder: {$n['merged']}");
        $this->info("Colour/icon updated: {$n['styled']}");
        $this->info("Transactions moved to Gas Cylinder: {$n['moved']}");
    }

    private function syncHolder(User|Household $holder, array &$n): void
    {
        $column = $holder instanceof User ? 'user_id' : 'household_id';
        $expense = fn () => Category::where($column, $holder->id)->where('type', 'expense');

        if ($gas = $expense()->where('name', 'Gas')->first()) {
            if ($target = $expense()->where('name', 'Gas Cylinder')->first()) {
                Transaction::where('category_id', $gas->id)->update(['category_id' => $target->id]);
                Bill::where('category_id', $gas->id)->update(['category_id' => $target->id]);
                if (! CategoryBudget::where('category_id', $target->id)->exists()) {
                    CategoryBudget::where('category_id', $gas->id)->update(['category_id' => $target->id]);
                }
                $gas->delete();
                $n['merged']++;
            } else {
                $gas->update(['name' => 'Gas Cylinder']);
                $n['renamed']++;
            }
        }

        foreach (SeedDefaultCategories::EXPENSE as [$name, $icon, $color]) {
            $n['styled'] += $expense()->where('name', $name)->where(fn ($q) => $q->where('icon', '!=', $icon)->orWhere('color', '!=', $color))
                ->update(['icon' => $icon, 'color' => $color]);
        }

        $query = Transaction::where('type', 'expense')
            ->where(fn ($q) => $holder instanceof User
                ? $q->where('scope', 'personal')->where('created_by', $holder->id)
                : $q->where('scope', 'family')->where('household_id', $holder->id))
            ->where(function ($q) {
                foreach (self::CYLINDER_WORDS as $word) {
                    $q->orWhereRaw('LOWER(description) LIKE ?', ["%$word%"])->orWhereRaw('LOWER(note) LIKE ?', ["%$word%"]);
                }
            });

        if (! (clone $query)->exists()) {
            return;
        }

        $target = $expense()->where('name', 'Gas Cylinder')->first()
            ?? Category::create([$column => $holder->id, 'name' => 'Gas Cylinder', 'type' => 'expense', 'icon' => 'lpg-cylinder', 'color' => '#e2e02a']);

        $n['moved'] += $query->where('category_id', '!=', $target->id)->update(['category_id' => $target->id]);
    }
}
