<?php

use App\Actions\Dashboard\BuildSummary;
use App\Actions\Dashboard\CategorySpend;
use App\Actions\Transaction\ListTransactions;
use App\Models\User;
use App\Support\Period;
use Carbon\CarbonImmutable as C;

function summaryFor(User $u, Period $p, string $scope = 'personal'): array
{
    return app(BuildSummary::class)->handle($u, $scope, $p);
}

function addTxn(User $u, int $amount, $category, string $date, array $o = []): void
{
    makeTxn($o + ['amount' => $amount, 'date' => $date, 'created_by' => $u->id, 'category_id' => $category->id]);
}

// --- Summary aggregation ---

it('builds a 6 week series with zero weeks, weeks starting Monday across year end', function () {
    $u = User::factory()->create();
    $cat = makeCategory($u);
    addTxn($u, 1000, $cat, '2026-12-28');
    addTxn($u, 2000, $cat, '2027-01-03');
    addTxn($u, 500, $cat, '2026-12-27');
    addTxn($u, 700, $cat, '2026-11-30');

    $series = summaryFor($u, Period::week(C::parse('2027-01-01')))['series'];

    expect(array_column($series, 'label'))->toBe(['23 NOV', '30 NOV', '07 DEC', '14 DEC', '21 DEC', '28 DEC'])
        ->and(array_column($series, 'total'))->toBe([0, 700, 0, 0, 500, 3000]);
});

it('builds monthly, yearly and FY series', function () {
    $u = User::factory()->create();
    $cat = makeCategory($u);
    addTxn($u, 100, $cat, '2027-02-10');
    addTxn($u, 200, $cat, '2026-04-01');
    addTxn($u, 400, $cat, '2026-03-31');
    addTxn($u, 800, $cat, '2024-06-01');

    expect(array_column(summaryFor($u, Period::fy(C::parse('2027-02-01')))['series'], 'total'))->toBe([0, 0, 0, 800, 400, 300])
        ->and(array_column(summaryFor($u, Period::year(C::parse('2026-05-01')))['series'], 'total'))->toBe([0, 0, 0, 800, 0, 600])
        ->and(array_column(summaryFor($u, Period::month(C::parse('2027-02-01')))['series'], 'total')[5])->toBe(100);
});

it('totals a range and reports income, spend and the latest three transactions', function () {
    $u = User::factory()->create();
    $cat = makeCategory($u);
    foreach (['2026-01-01', '2026-01-10', '2026-01-20', '2026-01-31'] as $i => $d) {
        addTxn($u, 1000 * ($i + 1), $cat, $d);
    }
    addTxn($u, 5000, $cat, '2026-01-15', ['type' => 'income']);
    addTxn($u, 9999, $cat, '2026-02-01');

    $s = summaryFor($u, Period::range(C::parse('2026-01-05'), C::parse('2026-01-31')));

    expect($s['spent'])->toBe(9000)->and($s['income'])->toBe(5000)->and($s['series'])->toBe([])
        ->and($s['latest'])->toHaveCount(3)->and($s['latest'][0]->date->toDateString())->toBe('2026-01-31')
        ->and(summaryFor($u, Period::all())['spent'])->toBe(19999);
});

it('shows spend areas with the increase over the previous period, and none for all-time', function () {
    $u = User::factory()->create();
    [$food, $fuel] = [makeCategory($u), makeCategory($u)];
    addTxn($u, 3000, $food, '2026-12-30');
    addTxn($u, 1000, $food, '2026-12-23');
    addTxn($u, 500, $fuel, '2026-12-29');
    addTxn($u, 500, $fuel, '2026-12-22');

    $areas = summaryFor($u, Period::week(C::parse('2026-12-30')))['areas'];
    expect($areas[0]['category']->id)->toBe($food->id)->and($areas[0]['moreThanLast'])->toBe(2000)
        ->and($areas[1]['moreThanLast'])->toBeNull();

    $fy = summaryFor($u, Period::fy(C::parse('2026-12-30')))['areas'];
    expect($fy[0]['amount'])->toBe(4000)->and($fy[0]['moreThanLast'])->toBe(4000)
        ->and(summaryFor($u, Period::all())['areas'][0]['moreThanLast'])->toBe(4000);
});

it('keeps personal and family summaries apart', function () {
    [$h, $a, $b] = makeFamily();
    [$mine, $fam] = [makeCategory($a), makeCategory($h)];
    addTxn($a, 1000, $mine, '2026-06-10');
    addTxn($b, 3000, $fam, '2026-06-10', ['scope' => 'family', 'household_id' => $h->id]);

    $p = Period::month(C::parse('2026-06-01'));
    expect(summaryFor($a, $p)['spent'])->toBe(1000)->and(summaryFor($a, $p, 'family')['spent'])->toBe(3000)
        ->and(summaryFor($b, $p)['spent'])->toBe(0);
});

it('drills a category into a year and gives yearly bars', function () {
    $u = User::factory()->create();
    $cat = makeCategory($u);
    addTxn($u, 1000, $cat, '2025-03-01');
    addTxn($u, 2000, $cat, '2026-03-01');
    addTxn($u, 9000, makeCategory($u), '2026-03-01');

    $r = app(CategorySpend::class)->handle($u, $cat, Period::year(C::parse('2026-01-01')));
    expect($r['total'])->toBe(2000)->and(array_column($r['series'], 'label'))->toBe(['2021', '2022', '2023', '2024', '2025', '2026'])
        ->and($r['series'][4]['total'])->toBe(1000);

    $range = app(CategorySpend::class)->handle($u, $cat, Period::range(C::parse('2025-01-01'), C::parse('2026-12-31')));
    expect($range['total'])->toBe(3000)->and($range['series'])->toBe([]);
});

// --- Summary page ---

it('renders the summary page for each view and rejects family without a household', function () {
    $u = User::factory()->create();
    $cat = makeCategory($u);
    addTxn($u, 12345, $cat, now()->toDateString());

    foreach (['', '?view=weekly', '?view=yearly&period=2026', '?view=fy&period=2026', '?view=range&from=2026-01-01&to=2026-02-01', '?view=all', '?view=bogus&period=zzz'] as $q) {
        $this->actingAs($u)->get('/summary'.$q)->assertOk();
    }
    $this->actingAs($u)->get('/summary')->assertSee('₹123.45')->assertSee($cat->name);
    $this->actingAs($u)->get('/summary?scope=family')->assertRedirect(route('household.index'));
});

it('does not show another family summary to a non-member', function () {
    [$h, $a] = makeFamily(1);
    $outsider = User::factory()->create();
    addTxn($a, 7777, makeCategory($h), now()->toDateString(), ['scope' => 'family', 'household_id' => $h->id]);

    $this->actingAs($outsider)->get('/summary?scope=family&household_id='.$h->id)->assertRedirect(route('household.index'));
    $this->actingAs($a)->get('/summary?scope=family')->assertOk()->assertSee('₹77.77');
});

// --- Transaction list filters ---

function listFor(User $u, array $filters = [], string $scope = 'personal', ?Period $p = null): array
{
    return app(ListTransactions::class)->handle($u, $scope, $p ?? Period::month(C::parse('2026-06-01')), $filters);
}

function listIds(array $result): array
{
    return collect($result['transactions']->items())->pluck('id')->sort()->values()->all();
}

it('filters by type, category, account, search and date range, with totals for the filtered set', function () {
    $u = User::factory()->create();
    [$food, $fuel] = [makeCategory($u), makeCategory($u)];
    [$cash, $bank] = [makeAccount($u), makeAccount($u)];
    $a = makeTxn(['amount' => 1000, 'date' => '2026-06-05', 'created_by' => $u->id, 'category_id' => $food->id, 'account_id' => $cash->id, 'description' => 'Lunch 100%']);
    $b = makeTxn(['amount' => 2000, 'date' => '2026-06-10', 'created_by' => $u->id, 'category_id' => $fuel->id, 'account_id' => $bank->id, 'note' => 'petrol_pump']);
    $c = makeTxn(['type' => 'income', 'amount' => 5000, 'date' => '2026-06-12', 'created_by' => $u->id, 'category_id' => $food->id, 'account_id' => $bank->id]);

    expect(listIds(listFor($u)))->toBe([$a->id, $b->id, $c->id])
        ->and(listIds(listFor($u, ['type' => 'income'])))->toBe([$c->id])
        ->and(listIds(listFor($u, ['categories' => [$fuel->id]])))->toBe([$b->id])
        ->and(listIds(listFor($u, ['categories' => [$fuel->id, $food->id]])))->toBe([$a->id, $b->id, $c->id])
        ->and(listIds(listFor($u, ['account' => $cash->id])))->toBe([$a->id])
        ->and(listIds(listFor($u, ['q' => '100%'])))->toBe([$a->id])
        ->and(listIds(listFor($u, ['q' => 'trol_p'])))->toBe([$b->id])
        ->and(listIds(listFor($u, ['q' => 'x_y'])))->toBe([])
        ->and(listIds(listFor($u, [], 'personal', Period::range(C::parse('2026-06-06'), C::parse('2026-06-12')))))->toBe([$b->id, $c->id]);

    $r = listFor($u, ['account' => $bank->id]);
    expect($r['income'])->toBe(5000)->and($r['expense'])->toBe(2000);
});

it('ignores category, account and member ids outside the users scope', function () {
    [$h, $a, $b] = makeFamily();
    $other = User::factory()->create();
    $mine = makeCategory($a);
    $t = makeTxn(['amount' => 1000, 'date' => '2026-06-05', 'created_by' => $a->id, 'category_id' => $mine->id]);

    $r = listFor($a, ['categories' => [makeCategory($other)->id], 'account' => makeAccount($other)->id, 'member' => $other->id]);
    expect(listIds($r))->toBe([$t->id]);

    // a foreign id alongside a valid one only narrows by the valid one
    $x = makeTxn(['amount' => 1, 'date' => '2026-06-06', 'created_by' => $a->id, 'category_id' => makeCategory($a)->id]);
    expect(listIds(listFor($a, ['categories' => [$mine->id, makeCategory($other)->id]])))->toBe([$t->id]);
    expect($x->id)->not->toBe($t->id);
});

it('filters by member in family only', function () {
    [$h, $a, $b] = makeFamily();
    $cat = makeCategory($h);
    $ta = makeTxn(['scope' => 'family', 'household_id' => $h->id, 'amount' => 1000, 'date' => '2026-06-05', 'created_by' => $a->id, 'category_id' => $cat->id]);
    $tb = makeTxn(['scope' => 'family', 'household_id' => $h->id, 'amount' => 2000, 'date' => '2026-06-05', 'created_by' => $b->id, 'category_id' => $cat->id]);
    $pa = makeTxn(['amount' => 500, 'date' => '2026-06-05', 'created_by' => $a->id, 'category_id' => makeCategory($a)->id]);

    expect(listIds(listFor($a, ['member' => $b->id], 'family')))->toBe([$tb->id])
        ->and(listIds(listFor($a, ['member' => $b->id], 'personal')))->toBe([$pa->id])
        ->and(listIds(listFor($a, ['member' => User::factory()->create()->id], 'family')))->toBe([$ta->id, $tb->id]);
});

it('paginates 50 per page', function () {
    $u = User::factory()->create();
    $cat = makeCategory($u);
    foreach (range(1, 55) as $i) {
        makeTxn(['amount' => 100, 'date' => '2026-06-10', 'created_by' => $u->id, 'category_id' => $cat->id]);
    }

    $r = listFor($u);
    expect($r['transactions']->count())->toBe(50)->and($r['transactions']->hasMorePages())->toBeTrue()->and($r['expense'])->toBe(5500);
    $this->actingAs($u)->get('/transactions?month=2026-06&page=2')->assertOk();
});

it('validates list filters from the query string', function () {
    $u = User::factory()->create();

    $this->actingAs($u)->get('/transactions?type=bogus')->assertSessionHasErrors('type');
    $this->actingAs($u)->get('/transactions?from=nope')->assertSessionHasErrors('from');
    $this->actingAs($u)->get('/transactions?categories=1')->assertSessionHasErrors('categories');
    $this->actingAs($u)->get('/transactions?month=2026-06&type=expense&q=abc&categories[]=1&account=1')->assertOk();
    $this->actingAs($u)->get('/transactions?from=2026-01-01&to=2026-03-31')->assertOk()->assertSee('01 Jan 2026 - 31 Mar 2026');
});

// --- CSV export ---

function csvRows(string $raw): array
{
    $h = fopen('php://memory', 'w+');
    fwrite($h, $raw);
    rewind($h);
    $rows = [];
    while (($row = fgetcsv($h, null, ',', '"', '')) !== false) {
        $rows[] = $row;
    }

    return $rows;
}

it('requires login for summary and export', function () {
    $this->get('/summary')->assertRedirect('/login');
    $this->get('/transactions/export')->assertRedirect('/login');
});

it('exports the filtered list as csv with decimal amounts, escaping and formula guard', function () {
    $u = User::factory(['name' => 'Asha'])->create();
    $cat = makeCategory($u);
    $cat->update(['name' => 'Food, "Dining"']);
    $acc = makeAccount($u);
    $acc->update(['name' => 'HDFC']);
    makeTxn(['amount' => 123450, 'date' => '2026-06-05', 'created_by' => $u->id, 'category_id' => $cat->id, 'account_id' => $acc->id, 'description' => 'Lunch, "big"', 'note' => "line1\nline2"]);
    makeTxn(['amount' => 5, 'date' => '2026-06-04', 'created_by' => $u->id, 'category_id' => $cat->id, 'description' => '=SUM(A1)']);
    makeTxn(['amount' => 100, 'date' => '2026-07-04', 'created_by' => $u->id, 'category_id' => $cat->id]);

    $res = $this->actingAs($u)->get('/transactions/export?month=2026-06');
    $res->assertOk()->assertDownload('transactions-personal-2026-06-01-2026-06-30.csv');
    $raw = $res->streamedContent();
    $rows = csvRows($raw);

    expect($rows[0])->toBe(['Date', 'Type', 'Scope', 'Description', 'Category', 'Account', 'Amount', 'Note', 'Added by'])
        ->and($rows)->toHaveCount(3)
        ->and($rows[1])->toBe(['2026-06-04', 'expense', 'personal', "'=SUM(A1)", 'Food, "Dining"', '', '0.05', '', 'Asha'])
        ->and($rows[2])->toBe(['2026-06-05', 'expense', 'personal', 'Lunch, "big"', 'Food, "Dining"', 'HDFC', '1234.50', "line1\nline2", 'Asha']);
});

it('exports only what the filters match and uses the range in the filename', function () {
    $u = User::factory()->create();
    $cat = makeCategory($u);
    makeTxn(['amount' => 1000, 'date' => '2026-06-05', 'created_by' => $u->id, 'category_id' => $cat->id, 'description' => 'keep me']);
    makeTxn(['amount' => 2000, 'date' => '2026-06-06', 'created_by' => $u->id, 'category_id' => $cat->id, 'description' => 'other']);

    $res = $this->actingAs($u)->get('/transactions/export?from=2026-06-01&to=2026-06-30&q=keep');
    $res->assertDownload('transactions-personal-2026-06-01-2026-06-30.csv');
    expect($res->streamedContent())->toContain('keep me')->not->toContain('other');
    $this->actingAs($u)->get('/transactions/export?view=all')->assertDownload('transactions-personal-all.csv');
    $this->actingAs($u)->get('/transactions/export?type=bogus')->assertSessionHasErrors('type');
});

it('never leaks other users or scopes in the csv', function () {
    [$h, $a, $b] = makeFamily();
    $outsider = User::factory()->create();
    $fam = makeCategory($h);
    makeTxn(['scope' => 'family', 'household_id' => $h->id, 'amount' => 111, 'date' => '2026-06-05', 'created_by' => $a->id, 'category_id' => $fam->id, 'description' => 'fam-a']);
    makeTxn(['scope' => 'family', 'household_id' => $h->id, 'amount' => 222, 'date' => '2026-06-05', 'created_by' => $b->id, 'category_id' => $fam->id, 'description' => 'fam-b']);
    makeTxn(['amount' => 333, 'date' => '2026-06-05', 'created_by' => $a->id, 'category_id' => makeCategory($a)->id, 'description' => 'solo-a']);
    makeTxn(['amount' => 444, 'date' => '2026-06-05', 'created_by' => $b->id, 'category_id' => makeCategory($b)->id, 'description' => 'solo-b']);

    $family = $this->actingAs($a)->get('/transactions/export?scope=family&month=2026-06')->streamedContent();
    $personal = $this->actingAs($a)->get('/transactions/export?month=2026-06')->streamedContent();

    expect($family)->toContain('fam-a')->toContain('fam-b')->not->toContain('solo')
        ->and($personal)->toContain('solo-a')->not->toContain('solo-b')->not->toContain('fam-')
        ->and($family)->toContain(',family,');

    $this->actingAs($outsider)->get('/transactions/export?scope=family&month=2026-06&household_id='.$h->id)->assertRedirect(route('household.index'));
    expect($this->actingAs($outsider)->get('/transactions/export?month=2026-06')->streamedContent())->not->toContain('fam-')->not->toContain('solo');
});

it('renders the family list with member filter and the summary links', function () {
    [$h, $a, $b] = makeFamily();
    $this->actingAs($a)->get('/family/transactions?member='.$b->id.'&type=expense')->assertOk()->assertSee('Export CSV');
    $this->actingAs($a)->get('/family/dashboard')->assertOk()->assertSee('/summary?scope=family', false);
    $this->actingAs($a)->get('/dashboard')->assertOk()->assertSee('Summary');
});
