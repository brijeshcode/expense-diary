<?php

namespace App\Console\Commands;

use App\Support\ImportStore;
use Illuminate\Console\Command;

class PruneImports extends Command
{
    protected $signature = 'imports:prune';

    protected $description = 'Delete uploaded import files older than 24 hours';

    public function handle(): void
    {
        ImportStore::prune();
    }
}
