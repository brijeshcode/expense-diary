<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

class BackupRun extends Command
{
    protected $signature = 'backup:run {--keep=14 : Daily backups to keep} {--connection= : Database connection (default: app default)}';

    protected $description = 'Dump the database to storage/app/private/backups/expense-diary-YYYYMMDD.sql.gz and prune old backups';

    public function handle(): int
    {
        $conn = DB::connection($this->option('connection') ?: null);
        $config = $conn->getConfig();
        $disk = Storage::disk('local');

        // ponytail: dump is held in memory before gzip; fine for a personal/family DB, stream to a file if it grows past ~100MB.
        if ($conn->getDriverName() === 'sqlite') {
            $path = $config['database'];
            if ($path === ':memory:' || ! is_file($path)) {
                $this->error('SQLite database file not found.');

                return self::FAILURE;
            }
            $dump = file_get_contents($path);
        } elseif ($conn->getDriverName() === 'mysql') {
            $result = Process::env(['MYSQL_PWD' => (string) ($config['password'] ?? '')])->timeout(600)->run([
                config('database.mysqldump'), '--single-transaction', '--routines', '--no-tablespaces',
                '-h', (string) $config['host'], '-P', (string) $config['port'], '-u', (string) $config['username'], (string) $config['database'],
            ]);
            if ($result->failed() || $result->output() === '') {
                $this->error('mysqldump failed: '.trim($result->errorOutput()));

                return self::FAILURE;
            }
            $dump = $result->output();
        } else {
            $this->error('Unsupported database driver: '.$conn->getDriverName());

            return self::FAILURE;
        }

        $name = 'backups/expense-diary-'.now()->format('Ymd').'.sql.gz';
        $disk->put($name, gzencode($dump, 9));
        $this->info("Wrote {$name}");

        $old = collect($disk->files('backups'))->filter(fn ($f) => preg_match('#expense-diary-\d{8}\.sql\.gz$#', $f))->sort()->values();
        $old->slice(0, max(0, $old->count() - max(1, (int) $this->option('keep'))))->each(fn ($f) => $disk->delete($f));

        return self::SUCCESS;
    }
}
