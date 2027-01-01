<?php

use App\Actions\Category\SeedDefaultCategories;
use App\Actions\Import\CsvReader;
use App\Actions\Import\ImportMapper;
use App\Models\Account;
use App\Models\Category;
use App\Models\Household;
use App\Models\Transaction;
use App\Models\User;
use App\Support\ImportStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function csvFixture(string $name): string
{
    return file_get_contents(base_path("tests/fixtures/{$name}"));
}

function importUser(bool $family = false): array
{
    $user = User::factory()->create();
    $household = null;
    if ($family) {
        $household = Household::factory()->create(['created_by' => $user->id]);
        $household->users()->attach($user, ['role' => 'owner', 'joined_at' => now()]);
    }

    return [$user, $household];
}

// Runs upload -> map -> categories -> run for a fixture. Returns the import id.
function uploadFixture($test, User $user, string $name, string $scope = 'personal', ?array $mapping = null, ?string $format = null): string
{
    $test->actingAs($user)->post('/import', ['file' => UploadedFile::fake()->createWithContent($name, csvFixture($name)), 'scope' => $scope]);
    $id = collect(Storage::disk('local')->allFiles("imports/{$user->id}"))->first(fn ($f) => str_ends_with($f, '.csv'));
    $id = basename($id, '.csv');

    $csv = (new CsvReader)->read(csvFixture($name));
    $mapper = new ImportMapper;
    $mapping ??= $mapper->autoMap($csv['headers']);
    $format ??= $mapper->detectDateFormat(array_column($csv['rows'], $mapping['date']));
    $test->post("/import/{$id}/map", ['mapping' => $mapping, 'format' => $format])->assertRedirect("/import/{$id}/categories");

    return $id;
}

beforeEach(fn () => Storage::fake('local'));

// --- parsing ---------------------------------------------------------------

it('reads BOM + semicolon files and quoted commas', function () {
    $r = (new CsvReader)->read(csvFixture('bom_semicolon.csv'));
    expect($r['headers'])->toBe(['Date', 'Amount', 'Type', 'Category', 'Place'])->and($r['rows'])->toHaveCount(2);

    $q = (new CsvReader)->read(csvFixture('amount_type.csv'));
    expect($q['rows'][0][5])->toBe('Lunch, with team')->and($q['rows'][0][1])->toBe('1,23,456.50');
});

it('auto-maps headers by alias, case-insensitively', function () {
    $m = (new ImportMapper)->autoMap(['TXN DATE', 'Narration', 'Debit', 'credit', 'Payment Mode', 'Spend/Income', 'Remarks', 'Category']);
    expect($m)->toMatchArray(['date' => 0, 'description' => 1, 'debit' => 2, 'credit' => 3, 'account' => 4, 'type' => 5, 'note' => 6, 'category' => 7, 'amount' => null]);
});

it('parses date formats and rejects impossible dates', function (string $value, string $format, ?string $expected) {
    expect((new ImportMapper)->parseDate($value, $format))->toBe($expected);
})->with([
    ['05/01/2024', 'd/m/Y', '2024-01-05'],
    ['5-1-2024', 'd-m-Y', '2024-01-05'],
    ['5 Jan 2024', 'd M Y', '2024-01-05'],
    ['2024-01-05 10:30:00', 'Y-m-d', '2024-01-05'],
    ['05/01/24', 'd/m/y', '2024-01-05'],
    ['01/25/2024', 'm/d/Y', '2024-01-25'],
    ['32/01/2024', 'd/m/Y', null],
    ['05/01/24', 'd/m/Y', null],
    ['', 'd/m/Y', null],
]);

it('detects day-first for ambiguous dates and month-first only when forced by the data', function () {
    $m = new ImportMapper;
    expect($m->detectDateFormat(['01/02/2024', '03/04/2024']))->toBe('d/m/Y')
        ->and($m->detectDateFormat(['01/25/2024', '03/04/2024']))->toBe('m/d/Y')
        ->and($m->detectDateFormat(['2024-01-05']))->toBe('Y-m-d');
});

it('parses amounts with symbols, Indian grouping, sign and Dr/Cr', function (string $value, ?int $paise, bool $neg, bool $dr, bool $cr) {
    expect((new ImportMapper)->parseAmount($value))->toBe(['paise' => $paise, 'negative' => $neg, 'dr' => $dr, 'cr' => $cr]);
})->with([
    ['₹1,23,456.50', 12345650, false, false, false],
    ['-250', 25000, true, false, false],
    ['250 Dr', 25000, false, true, false],
    ['Rs. 99.5 Cr', 9950, false, false, true],
    ['150,50', 15050, false, false, false],
    ['abc', null, false, false, false],
    ['1.234', null, false, false, false],
]);

it('infers types and skips transfers', function () {
    $m = new ImportMapper;
    expect($m->inferType('Spend'))->toBe('expense')->and($m->inferType('DR'))->toBe('expense')
        ->and($m->inferType('Credit'))->toBe('income')->and($m->inferType('transfer'))->toBe('transfer')->and($m->inferType('x'))->toBeNull();

    $rows = $m->parseRows([['05/01/2024', '10', 'Transfer']], ['date' => 0, 'amount' => 1, 'type' => 2], 'd/m/Y');
    expect($rows[0]['error'])->toBe('Transfers are not imported');
});

it('derives type from sign, Dr/Cr and debit/credit columns', function () {
    $m = new ImportMapper;
    $one = fn ($amt) => $m->parseRows([['05/01/2024', $amt]], ['date' => 0, 'amount' => 1], 'd/m/Y')[0]['data']['type'];
    expect($one('-10'))->toBe('expense')->and($one('10 Dr'))->toBe('expense')->and($one('10 Cr'))->toBe('income');

    $two = $m->parseRows([['05/01/2024', '5', ''], ['05/01/2024', '', '7']], ['date' => 0, 'debit' => 1, 'credit' => 2], 'd/m/Y');
    expect($two[0]['data']['type'])->toBe('expense')->and($two[1]['data']['type'])->toBe('income')->and($two[1]['data']['amount'])->toBe(700);
});

// --- flow ------------------------------------------------------------------

it('imports amount + type file with category auto-match and creation', function () {
    [$user] = importUser();
    $food = Category::factory()->create(['user_id' => $user->id, 'name' => 'Food and Dining', 'type' => 'expense']);
    $hdfc = makeAccount($user);
    $hdfc->update(['name' => 'hdfc']);

    $id = uploadFixture($this, $user, 'amount_type.csv');
    $this->get("/import/{$id}/categories")->assertOk()->assertSee('Food &amp; Dining', false)->assertSee('Create new category');

    $this->post("/import/{$id}/run")->assertRedirect('/import/result');

    $t = Transaction::orderBy('id')->get();
    expect($t)->toHaveCount(2)
        ->and($t[0]->amount)->toBe(12345650)->and($t[0]->category_id)->toBe($food->id)->and($t[0]->account_id)->toBe($hdfc->id)
        ->and($t[0]->description)->toBe('Lunch, with team')->and($t[0]->created_by)->toBe($user->id)->and($t[0]->scope->value)->toBe('personal')
        ->and($t[1]->type->value)->toBe('income');
    $salary = Category::firstWhere('name', 'Salary');
    expect($salary->icon)->toBe('banknote')->and($salary->is_quick)->toBeFalse()->and($salary->user_id)->toBe($user->id)->and($salary->type->value)->toBe('income');
    expect(Storage::disk('local')->allFiles("imports/{$user->id}"))->toBe([]);

    $this->get('/import/result')->assertOk()->assertSee('2 imported')->assertSee('Transfers are not imported');
    $this->get('/import/skipped')->assertOk()->assertDownload('skipped-rows.csv');
});

it('imports debit/credit columns', function () {
    [$user] = importUser();
    $id = uploadFixture($this, $user, 'debit_credit.csv');
    $this->post("/import/{$id}/run");

    expect(Transaction::where('type', 'expense')->value('amount'))->toBe(120000)
        ->and(Transaction::where('type', 'income')->value('amount'))->toBe(30000);
});

it('imports BOM + semicolon file with decimal commas', function () {
    [$user] = importUser();
    $id = uploadFixture($this, $user, 'bom_semicolon.csv');
    $this->post("/import/{$id}/run");

    expect(Transaction::orderBy('id')->pluck('amount')->all())->toBe([15050, 7500])
        ->and(Transaction::first()->description)->toBe('Cafe');
});

it('is idempotent on re-import and keeps genuine repeats within one file', function () {
    [$user] = importUser();
    $id = uploadFixture($this, $user, 'bom_semicolon.csv');
    $this->post("/import/{$id}/run");
    $id2 = uploadFixture($this, $user, 'bom_semicolon.csv');
    $this->post("/import/{$id2}/run");

    expect(Transaction::count())->toBe(2);
    expect(session('import_result.skipped'))->toHaveCount(2)->and(session('import_result.skipped.0.reason'))->toContain('Duplicate');
});

it('keeps identical rows within one file as separate transactions', function () {
    [$user] = importUser();
    $csv = "Date,Amount,Description\n05/01/2024,10,Tea\n05/01/2024,10,Tea\n";
    $this->actingAs($user)->post('/import', ['file' => UploadedFile::fake()->createWithContent('a.csv', $csv), 'scope' => 'personal']);
    $id = basename(Storage::disk('local')->allFiles("imports/{$user->id}")[0], '.csv');
    $this->post("/import/{$id}/map", ['mapping' => ['date' => 0, 'amount' => 1, 'description' => 2], 'format' => 'd/m/Y']);
    $this->post("/import/{$id}/run");

    expect(Transaction::count())->toBe(2);
});

it('reports invalid rows with row numbers and reasons', function () {
    [$user] = importUser();
    $id = uploadFixture($this, $user, 'invalid_rows.csv');
    $this->post("/import/{$id}/run");

    expect(Transaction::count())->toBe(1)
        ->and(session('import_result.skipped'))->toBe([
            ['row' => 3, 'reason' => 'Invalid date "32/01/2024"'],
            ['row' => 4, 'reason' => 'Invalid amount "abc"'],
            ['row' => 5, 'reason' => 'Unknown type "Weird"'],
        ]);
});

it('matches accounts by name, creates on request, never uses others accounts', function () {
    [$user] = importUser();
    [$other] = importUser();
    $theirs = Account::factory()->create(['user_id' => $other->id, 'name' => 'HDFC']);
    $mine = Account::factory()->create(['user_id' => $user->id, 'name' => 'Hdfc']);

    $id = uploadFixture($this, $user, 'amount_type.csv');
    $this->post("/import/{$id}/run", ['accounts' => ['0' => 'create']]);
    expect(Account::where('user_id', $user->id)->count())->toBe(2)
        ->and(Transaction::first()->account_id)->not->toBe($theirs->id);

    $id2 = uploadFixture($this, $user, 'amount_type.csv');
    $this->post("/import/{$id2}/run", ['accounts' => ['0' => (string) $theirs->id]])->assertSessionHasErrors('accounts');
    expect($mine->fresh()->name)->toBe('Hdfc');
});

it('rejects another users category and wrong-type category choices', function () {
    [$user] = importUser();
    [$other] = importUser();
    $theirs = Category::factory()->create(['user_id' => $other->id, 'name' => 'Food', 'type' => 'expense']);
    $income = Category::factory()->create(['user_id' => $user->id, 'name' => 'Pay', 'type' => 'income']);

    $id = uploadFixture($this, $user, 'bom_semicolon.csv');
    $this->post("/import/{$id}/run", ['categories' => ['0' => (string) $theirs->id]])->assertSessionHasErrors('categories');
    $this->post("/import/{$id}/run", ['categories' => ['0' => (string) $income->id]])->assertSessionHasErrors('categories');
    expect(Transaction::count())->toBe(0)->and(Category::where('name', 'Food')->where('user_id', $user->id)->exists())->toBeFalse();
});

it('imports family scope only for members and uses family categories', function () {
    [$user, $household] = importUser(true);
    $fam = Category::factory()->create(['user_id' => null, 'household_id' => $household->id, 'name' => 'Food', 'type' => 'expense']);
    Category::factory()->create(['user_id' => $user->id, 'name' => 'Food', 'type' => 'expense']);

    $id = uploadFixture($this, $user, 'bom_semicolon.csv', 'family');
    $this->post("/import/{$id}/run");

    expect(Transaction::where('scope', 'family')->where('household_id', $household->id)->where('category_id', $fam->id)->count())->toBe(2)
        ->and(Transaction::first()->created_by)->toBe($user->id);
});

it('rejects family import for non-members, at upload and at run', function () {
    [$user] = importUser();
    $this->actingAs($user)->post('/import', ['file' => UploadedFile::fake()->createWithContent('a.csv', csvFixture('bom_semicolon.csv')), 'scope' => 'family'])
        ->assertSessionHasErrors('scope');

    $id = uploadFixture($this, $user, 'bom_semicolon.csv');
    ImportStore::saveMeta($user->id, $id, ['scope' => 'family'] + ImportStore::meta($user->id, $id));
    $this->post("/import/{$id}/run")->assertSessionHasErrors('scope');
    expect(Transaction::count())->toBe(0);
});

it('does not let another user open or run someones import', function () {
    [$user] = importUser();
    [$other] = importUser();
    $id = uploadFixture($this, $user, 'bom_semicolon.csv');

    $this->actingAs($other)->get("/import/{$id}/map")->assertNotFound();
    $this->post("/import/{$id}/run")->assertNotFound();
});

it('requires a date and an amount column, and a csv file', function () {
    [$user] = importUser();
    $this->actingAs($user)->post('/import', ['file' => UploadedFile::fake()->create('a.pdf', 10), 'scope' => 'personal'])->assertSessionHasErrors('file');

    $id = uploadFixture($this, $user, 'bom_semicolon.csv');
    $this->post("/import/{$id}/map", ['mapping' => ['date' => '0'], 'format' => 'd/m/Y'])->assertSessionHasErrors('mapping.amount');
    $this->post("/import/{$id}/map", ['mapping' => ['amount' => '1'], 'format' => 'd/m/Y'])->assertSessionHasErrors('mapping.date');
});

it('deletes the stored file after import and prunes files older than a day', function () {
    [$user] = importUser();
    $old = ImportStore::put($user->id, 'x');
    touch(Storage::disk('local')->path("imports/{$user->id}/{$old}.csv"), now()->subDays(2)->getTimestamp());

    $fresh = ImportStore::put($user->id, 'y'); // put() prunes
    expect(ImportStore::exists($user->id, $old))->toBeFalse()->and(ImportStore::exists($user->id, $fresh))->toBeTrue();

    touch(Storage::disk('local')->path("imports/{$user->id}/{$fresh}.csv"), now()->subDays(2)->getTimestamp());
    $this->artisan('imports:prune')->assertSuccessful();
    expect(ImportStore::exists($user->id, $fresh))->toBeFalse();
});

// --- Moneyview export --------------------------------------------------------

function moneyviewTsv(array $rows): string
{
    $head = "Date\tType\tSubType\tTxn Type\tPayment Type\tMerchant/Receiver/Sender\tCategory\tBank Name\tAccount Id\tAccount Type\tCredit\tDebit\tBalance\tOutstanding\tAvailable Limit\tNotes\n";

    return $head.implode("\n", array_map(fn ($r) => implode("\t", $r), $rows))."\n";
}

function mvRow(string $date = '2017/Oct/16 13:55:04', string $type = 'debit-transaction', string $sub = 'expense', string $desc = 'Tea', string $cat = 'Others', string $credit = '0.0', string $debit = '10.0'): array
{
    return [$date, $type, $sub, 'regular', 'null', $desc, $cat, 'Cash Spend', 'cash', 'cash', $credit, $debit, '0.0', '0.0', '0.0', 'null'];
}

function uploadTsv($test, User $user, string $contents): string
{
    $test->actingAs($user)->post('/import', ['file' => UploadedFile::fake()->createWithContent('export.tsv', $contents), 'scope' => 'personal'])->assertSessionDoesntHaveErrors();

    return basename(collect(Storage::disk('local')->allFiles("imports/{$user->id}"))->first(fn ($f) => str_ends_with($f, '.csv')), '.csv');
}

it('detects a Moneyview export and presets the mapping', function () {
    [$user] = importUser();
    $id = uploadTsv($this, $user, csvFixture('moneyview_sample.tsv'));

    $this->get("/import/{$id}/map")->assertOk()->assertSee('Detected: Moneyview export');
    $csv = (new CsvReader)->read(csvFixture('moneyview_sample.tsv'));
    $mapper = new ImportMapper;
    expect($mapper->moneyviewColumns($csv['headers']))->not->toBeNull()
        ->and($mapper->moneyviewMapping($mapper->moneyviewColumns($csv['headers'])))->toMatchArray(['date' => 0, 'description' => 5, 'category' => 6, 'credit' => 10, 'debit' => 11, 'note' => 15])
        ->and($mapper->detectDateFormat(array_column($csv['rows'], 0)))->toBe('Y/M/d')
        ->and($mapper->moneyviewColumns(['Date', 'Amount']))->toBeNull();
});

it('imports the Moneyview sample end to end', function () {
    [$user] = importUser();
    (new SeedDefaultCategories)->handle($user);
    $existingCash = Account::factory()->create(['user_id' => $user->id, 'name' => 'Cash']);

    $id = uploadTsv($this, $user, csvFixture('moneyview_sample.tsv'));
    $this->post("/import/{$id}/map", ['mapping' => (new ImportMapper)->moneyviewMapping((new ImportMapper)->moneyviewColumns((new CsvReader)->read(csvFixture('moneyview_sample.tsv'))['headers'])), 'format' => 'Y/M/d'])->assertRedirect();
    $this->get("/import/{$id}/categories")->assertOk()->assertSee('Demo Bank DEMO-x1234');
    $this->post("/import/{$id}/run")->assertRedirect('/import/result');

    $t = Transaction::orderBy('date')->orderBy('id')->get();
    expect($t)->toHaveCount(5)
        ->and($t->pluck('date')->map->format('Y-m-d')->all())->toBe(['2026-03-05', '2026-03-06', '2026-03-06', '2026-03-07', '2026-03-07'])
        ->and($t->pluck('amount')->all())->toBe([12000, 4500, 29900, 85000, 9550])
        ->and($t[0]->description)->toBe('Bus pass 🚌')
        ->and($t->pluck('note')->filter()->all())->toBe([]);

    expect(Category::where('user_id', $user->id)->where('name', 'Newspaper')->first()?->icon)->toBe('circle');
    $obc = Account::where('user_id', $user->id)->where('name', 'Demo Bank DEMO-x1234')->first();
    expect($obc->type->value)->toBe('bank')
        ->and(Account::where('user_id', $user->id)->where('name', 'Cash')->count())->toBe(1)
        ->and($t[0]->account_id)->toBe($existingCash->id)
        ->and($t->firstWhere('amount', 29900)->account_id)->toBe($obc->id);
});

it('maps Moneyview credit to income, skips zero amounts and transfers, and is idempotent', function () {
    [$user] = importUser();
    $tsv = moneyviewTsv([
        mvRow(cat: 'Salary', type: 'credit-transaction', sub: 'income', credit: '5000.0', debit: '0.0', desc: 'Pay'),
        mvRow(desc: 'Nothing', credit: '0.0', debit: '0.0'),
        mvRow(desc: 'Own', sub: 'transfer'),
        mvRow(desc: 'Move', cat: 'A/c to A/c'),
    ]);
    $run = function () use ($tsv, $user) {
        $id = uploadTsv($this, $user, $tsv);
        $this->post("/import/{$id}/map", ['mapping' => ['date' => 0, 'debit' => 11, 'credit' => 10, 'description' => 5, 'category' => 6, 'note' => 15], 'format' => 'Y/M/d']);
        $this->post("/import/{$id}/run")->assertRedirect('/import/result');

        return session('import_result');
    };

    $first = $run->call($this);
    expect($first['imported'])->toBe(2)->and(collect($first['skipped'])->pluck('reason')->all())->toBe(['zero amount', 'transfer'])
        ->and(Transaction::where('type', 'income')->value('amount'))->toBe(500000)
        ->and(Transaction::where('description', 'Move')->first()->category->name)->toBe('A/c to A/c');

    $second = $run->call($this);
    expect($second['imported'])->toBe(0)->and(Transaction::count())->toBe(2);
});

it('imports a large Moneyview file in chunks', function () {
    [$user] = importUser();
    $rows = [];
    foreach (range(1, 5000) as $i) {
        $rows[] = mvRow(date: '2020/Jan/'.sprintf('%02d', $i % 28 + 1).' 10:00:00', desc: "Item {$i}", cat: 'Cat '.($i % 7), debit: (string) ($i + 0.5));
    }
    $id = uploadTsv($this, $user, moneyviewTsv($rows));
    $this->post("/import/{$id}/map", ['mapping' => ['date' => 0, 'debit' => 11, 'credit' => 10, 'description' => 5, 'category' => 6, 'note' => 15], 'format' => 'Y/M/d']);
    $this->post("/import/{$id}/run")->assertRedirect('/import/result');

    expect(Transaction::count())->toBe(5000)->and(Category::where('user_id', $user->id)->where('name', 'like', 'Cat %')->count())->toBe(7)
        ->and((int) Transaction::sum('amount'))->toBe(array_sum(range(1, 5000)) * 100 + 5000 * 50);
});
