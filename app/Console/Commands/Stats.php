<?php

namespace App\Console\Commands;

use App\Models\Household;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Console\Command;

class Stats extends Command
{
    protected $signature = 'stats';

    protected $description = 'Print usage counts (no tracking, read straight from the database)';

    public function handle(): void
    {
        $since = now()->subDays(30);
        $this->table(['Expense Diary', 'Count'], [
            ['Users', User::count()],
            ['Users joined (30d)', User::where('created_at', '>=', $since)->count()],
            ['Households', Household::count()],
            ['Transactions (all)', Transaction::count()],
            ['Transactions added (30d)', Transaction::where('created_at', '>=', $since)->count()],
            ['Imported transactions', Transaction::whereNotNull('import_hash')->count()],
            ['Users with PIN', User::whereNotNull('pin_hash')->count()],
        ]);
    }
}
