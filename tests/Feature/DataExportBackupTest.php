<?php

use App\Models\Account;
use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

function zipFiles($response): array
{
    $tmp = tempnam(sys_get_temp_dir(), 'z');
    file_put_contents($tmp, file_get_contents($response->baseResponse->getFile()->getPathname()));
    $zip = new ZipArchive;
    $zip->open($tmp);
    $out = [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $out[$zip->getNameIndex($i)] = $zip->getFromIndex($i);
    }
    $zip->close();
    unlink($tmp);

    return $out;
}

it('exports only the member own data plus their household', function () {
    $w = sampleWorld();
    $stranger = User::factory()->create();
    $sCat = makeCategory($stranger);
    makeTxn(['created_by' => $stranger->id, 'category_id' => $sCat->id, 'description' => 'STRANGER-SECRET']);

    $files = zipFiles($this->actingAs($w['a'])->get('/settings/export')->assertOk());
    expect(array_keys($files))->toContain('transactions.csv', 'categories.csv', 'budgets.csv', 'bills.csv', 'goals.csv', 'accounts.csv', 'family-transactions.csv', 'family-categories.csv')
        ->and(implode($files))->not->toContain('STRANGER-SECRET')->not->toContain($sCat->name)
        ->and($files['transactions.csv'])->toContain('Shop 0')
        ->and($files['bills.csv'])->toContain('Rent')
        ->and($files['goals.csv'])->toContain('Trip')->toContain('10.00');

    $solo = zipFiles($this->actingAs($stranger)->get('/settings/export')->assertOk());
    expect(array_keys($solo))->not->toContain('family-transactions.csv')
        ->and(implode($solo))->not->toContain('Shop 0')->not->toContain('Rent');
});

it('does not leak personal data of another household member', function () {
    $w = sampleWorld();
    $files = zipFiles($this->actingAs($w['b'])->get('/settings/export')->assertOk());

    expect($files['transactions.csv'])->not->toContain('Shop 0')
        ->and($files)->toHaveKey('family-transactions.csv')
        ->and($files['accounts.csv'])->not->toContain($w['acc']->name);
});

it('neutralises spreadsheet formulas in exported names', function () {
    $u = User::factory()->create();
    Category::factory()->create(['user_id' => $u->id, 'name' => '=HYPERLINK("x")']);

    expect(zipFiles($this->actingAs($u)->get('/settings/export'))['categories.csv'])->toContain('\'=HYPERLINK');
});

it('requires login to export', function () {
    $this->get('/settings/export')->assertRedirect('/login');
});

it('dumps mysql through mysqldump, gzips it and keeps the last 14', function () {
    Storage::fake('local');
    config(['database.connections.mysql.password' => 'pw']);
    Process::fake(['*' => Process::result('-- dump')]);
    foreach (range(1, 20) as $d) {
        Storage::disk('local')->put(sprintf('backups/expense-diary-202601%02d.sql.gz', $d), 'x');
    }

    $this->artisan('backup:run', ['--connection' => 'mysql'])->assertSuccessful();

    $files = Storage::disk('local')->files('backups');
    expect($files)->toHaveCount(14)
        ->and($files)->not->toContain('backups/expense-diary-20260101.sql.gz')
        ->and($files)->toContain('backups/expense-diary-20260120.sql.gz')
        ->and(gzdecode(Storage::disk('local')->get('backups/expense-diary-'.now()->format('Ymd').'.sql.gz')))->toContain('-- dump');
    Process::assertRan(fn ($p) => is_array($p->command) && in_array('--single-transaction', $p->command));
});

it('fails without writing a backup when mysqldump fails', function () {
    Storage::fake('local');
    Process::fake(['*' => Process::result('', 'access denied', 2)]);

    $this->artisan('backup:run', ['--connection' => 'mysql'])->assertFailed();
    expect(Storage::disk('local')->files('backups'))->toBe([]);
});

it('prints usage stats', function () {
    sampleWorld();
    $this->artisan('stats')->expectsOutputToContain('Households')->assertSuccessful();
});

it('hides the account of a member with accounts disabled in family exports', function () {
    $w = sampleWorld();
    $w['b']->forceFill(['accounts_enabled' => false])->save();
    $bAcc = Account::factory()->create(['user_id' => $w['b']->id, 'name' => 'B-HIDDEN-BANK']);
    makeTxn(['created_by' => $w['b']->id, 'scope' => 'family', 'household_id' => $w['household']->id, 'category_id' => $w['fam']->id, 'account_id' => $bAcc->id, 'description' => 'B-FAMILY-TXN']);
    makeTxn(['created_by' => $w['a']->id, 'scope' => 'family', 'household_id' => $w['household']->id, 'category_id' => $w['fam']->id, 'account_id' => $w['acc']->id, 'description' => 'A-FAMILY-TXN']);

    $csv = $this->actingAs($w['a'])->get('/transactions/export?scope=family')->assertOk()->streamedContent();
    expect($csv)->toContain('B-FAMILY-TXN')->not->toContain('B-HIDDEN-BANK')->toContain($w['acc']->name);

    $files = zipFiles($this->actingAs($w['a'])->get('/settings/export')->assertOk());
    expect($files['family-transactions.csv'])->toContain('B-FAMILY-TXN')->not->toContain('B-HIDDEN-BANK')->toContain($w['acc']->name);
});
