<?php

namespace App\Actions\Import;

use App\Actions\Account\SaveAccount;
use App\Actions\Category\SaveCategory;
use App\Actions\Category\SeedDefaultCategories;
use App\Actions\Dashboard\MonthlyTotals;
use App\Models\Account;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RunImport
{
    private const ACCOUNT_ICONS = ['cash' => 'banknote', 'bank' => 'landmark', 'card' => 'credit-card', 'wallet' => 'wallet'];

    private const CHUNK = 500;

    public function __construct(private ImportMapper $mapper, private SaveCategory $saveCategory, private SaveAccount $saveAccount) {}

    /**
     * Distinct categories (per type) and account names in the valid rows, each with its auto-matched existing id.
     *
     * @param  list<array{row:int,error:?string,data:?array}>  $parsed
     * @return array{categories: list<array{name:string,type:string,count:int,match:?int}>, accounts: list<array{name:string,count:int,match:?int}>}
     */
    public function plan(User $user, string $scope, array $parsed, bool $createAccounts = false): array
    {
        $categories = [];
        $accounts = [];
        foreach ($parsed as $p) {
            if (! $p['data']) {
                continue;
            }
            $d = $p['data'];
            $name = $d['category'] !== '' ? $d['category'] : 'Uncategorized';
            $ck = $d['type'].'|'.$this->mapper->normalizeName($name);
            $categories[$ck] ??= ['name' => $name, 'type' => $d['type'], 'count' => 0];
            $categories[$ck]['count']++;
            if ($d['account'] !== '' && $user->accounts_enabled) {
                $ak = $this->mapper->normalizeName($d['account']);
                $accounts[$ak] ??= ['name' => $d['account'], 'count' => 0, 'type' => $d['account_type'] ?? 'bank'];
                $accounts[$ak]['count']++;
            }
        }

        $existing = $this->scopeCategories($user, $scope)->get();
        foreach ($categories as $ck => &$c) {
            $c['match'] = $existing->first(fn ($e) => $e->type->value === $c['type'] && $this->mapper->normalizeName($e->name) === explode('|', $ck, 2)[1])?->id;
        }
        unset($c);

        $own = $user->accounts()->where('archived', false)->get();
        foreach ($accounts as $ak => &$a) {
            $a['match'] = $own->first(fn ($e) => $this->mapper->normalizeName($e->name) === $ak)?->id;
            $a['default'] = $a['match'] ?? ($createAccounts ? 'create' : 'none');
        }
        unset($a);

        return ['categories' => array_values($categories), 'accounts' => array_values($accounts)];
    }

    /**
     * Choices are positional against plan(): categories[i] = existing id | 'new', accounts[i] = existing id | 'create' | 'none'.
     * Every id is re-verified against the user and scope.
     *
     * @return array{imported:int,skipped:list<array{row:int,reason:string}>,created:list<string>}
     */
    public function handle(User $user, string $scope, array $parsed, array $categoryChoices = [], array $accountChoices = [], bool $createAccounts = false): array
    {
        $holder = $user->holderFor($scope)
            ?? throw ValidationException::withMessages(['scope' => 'Join a family group to import family transactions.']);
        $holderKey = ($scope === 'family' ? 'h' : 'u').$holder->id;
        $plan = $this->plan($user, $scope, $parsed, $createAccounts);

        return DB::transaction(function () use ($user, $scope, $parsed, $categoryChoices, $accountChoices, $plan, $holderKey, $holder) {
            $created = [];
            $catIds = [];
            foreach ($plan['categories'] as $i => $c) {
                $choice = $categoryChoices[$i] ?? ($c['match'] ?? 'new');
                if ($choice === 'new') {
                    $cat = $this->saveCategory->handle($user, [
                        'name' => mb_substr($c['name'], 0, 60), 'type' => $c['type'], 'icon' => $this->iconFor($c['name'], $c['type']), 'scope' => $scope, 'is_quick' => false,
                        'color' => config('money.colors')[crc32($this->mapper->normalizeName($c['name'])) % count(config('money.colors'))],
                    ]);
                    $created[] = $cat->name;
                    $catIds[$i] = $cat->id;
                } else {
                    $owned = $this->scopeCategories($user, $scope)->whereKey((int) $choice)->where('type', $c['type'])->exists();
                    $owned || throw ValidationException::withMessages(['categories' => "Invalid category choice for \"{$c['name']}\"."]);
                    $catIds[$i] = (int) $choice;
                }
            }

            $accIds = [];
            foreach ($plan['accounts'] as $i => $a) {
                $choice = $accountChoices[$i] ?? $a['default'];
                if ($choice === 'none') {
                    $accIds[$i] = null;
                } elseif ($choice === 'create') {
                    $acc = $this->saveAccount->handle($user, [
                        'name' => mb_substr($a['name'], 0, 100), 'type' => $a['type'], 'opening_balance' => 0, 'icon' => self::ACCOUNT_ICONS[$a['type']] ?? 'landmark',
                        'color' => config('money.colors')[crc32($this->mapper->normalizeName($a['name'])) % count(config('money.colors'))],
                    ]);
                    $accIds[$i] = $acc->id;
                } else {
                    Account::whereKey((int) $choice)->where('user_id', $user->id)->where('archived', false)->exists()
                        || throw ValidationException::withMessages(['accounts' => "Invalid account choice for \"{$a['name']}\"."]);
                    $accIds[$i] = (int) $choice;
                }
            }

            $catIndex = array_flip(array_map(fn ($c) => $c['type'].'|'.$this->mapper->normalizeName($c['name']), $plan['categories']));
            $accIndex = array_flip(array_map(fn ($a) => $this->mapper->normalizeName($a['name']), $plan['accounts']));

            $skipped = [];
            $rows = [];
            $seen = [];
            foreach ($parsed as $p) {
                if (! $p['data']) {
                    $skipped[] = ['row' => $p['row'], 'reason' => $p['error']];

                    continue;
                }
                $d = $p['data'];
                // The nth identical row in a file hashes differently from the first, so genuine repeats survive but a re-import matches 1:1.
                $base = implode('|', [$holderKey, $d['date'], $d['amount'], $d['type'], $this->mapper->normalizeName($d['description'] ?? '')]);
                $seen[$base] = ($seen[$base] ?? 0) + 1;
                $rows[] = ['p' => $p, 'hash' => sha1($base.'|'.$seen[$base])];
            }

            // One query for every hash already stored for this holder.
            $existing = array_flip(Transaction::inScope($user, $scope)->whereNotNull('import_hash')->pluck('import_hash')->all());

            $imported = 0;
            $oldRows = false;
            $batch = [];
            $now = now()->toDateTimeString();
            foreach ($rows as $r) {
                $d = $r['p']['data'];
                if (isset($existing[$r['hash']])) {
                    $skipped[] = ['row' => $r['p']['row'], 'reason' => 'Duplicate (already imported)'];

                    continue;
                }
                $name = $d['category'] !== '' ? $d['category'] : 'Uncategorized';
                $batch[] = [
                    'type' => $d['type'], 'scope' => $scope, 'amount' => $d['amount'], 'date' => $d['date'],
                    'account_id' => $accIndex ? ($accIds[$accIndex[$this->mapper->normalizeName($d['account'])] ?? -1] ?? null) : null,
                    'category_id' => $catIds[$catIndex[$d['type'].'|'.$this->mapper->normalizeName($name)]],
                    'household_id' => $scope === 'family' ? $holder->id : null,
                    'created_by' => $user->id, 'description' => $d['description'], 'note' => $d['note'], 'import_hash' => $r['hash'],
                    'created_at' => $now, 'updated_at' => $now,
                ];
                $imported++;
                $oldRows = $oldRows || MonthlyTotals::isOld(Carbon::parse($d['date']));
                if (count($batch) === self::CHUNK) {
                    Transaction::insert($batch);
                    $batch = [];
                }
            }
            $batch && Transaction::insert($batch);
            $oldRows && MonthlyTotals::bump($scope === 'family' ? ['household', $holder->id] : ['user', $holder->id]);

            usort($skipped, fn ($a, $b) => $a['row'] <=> $b['row']);

            return ['imported' => $imported, 'skipped' => $skipped, 'created' => $created];
        });
    }

    // Icon of the default category with the same name and type, else a plain circle.
    private function iconFor(string $name, string $type): string
    {
        $norm = $this->mapper->normalizeName($name);
        foreach ($type === 'income' ? SeedDefaultCategories::INCOME : SeedDefaultCategories::EXPENSE as [$n, $icon]) {
            if ($this->mapper->normalizeName($n) === $norm) {
                return $icon;
            }
        }

        return 'circle';
    }

    private function scopeCategories(User $user, string $scope)
    {
        $holder = $user->holderFor($scope);

        return Category::query()->when(
            $scope === 'family',
            fn ($q) => $q->where('household_id', $holder?->id ?? 0),
            fn ($q) => $q->where('user_id', $user->id)->whereNull('household_id'),
        );
    }
}
