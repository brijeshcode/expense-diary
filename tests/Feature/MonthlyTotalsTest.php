<?php

use App\Actions\Dashboard\MonthlyTotals;
use App\Actions\Import\RunImport;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable as C;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

// Five years of month-start spending across two categories plus income, relative to today.
function agingFixture(): array
{
    $u = User::factory()->create();
    $food = makeCategory($u);
    $fuel = makeCategory($u);
    $salary = makeCategory($u, 'income');
    $start = C::now()->subYears(5)->startOfMonth();
    for ($i = 0; $i <= 60; $i++) {
        $d = $start->addMonths($i);
        makeTxn(['created_by' => $u->id, 'category_id' => $food->id, 'amount' => 1000 + $i, 'date' => $d->toDateString()]);
        makeTxn(['created_by' => $u->id, 'category_id' => $fuel->id, 'amount' => 50 + $i, 'date' => $d->addDays(9)->min(C::now())->toDateString()]);
        makeTxn(['created_by' => $u->id, 'category_id' => $salary->id, 'type' => 'income', 'amount' => 9000, 'date' => $d->toDateString()]);
    }

    return [$u, $food, $fuel, $start];
}

// Straight from the table, no cache.
function directMonths(User $u, C $from, C $to): array
{
    $out = [];
    foreach (Transaction::where('created_by', $u->id)->whereIn('type', ['expense', 'income'])->get() as $t) {
        $k = $t->date->format('Y-m');
        $out[$k] ??= ['expense' => 0, 'income' => 0, 'cat' => []];
        if ($t->type->value === 'income') {
            $out[$k]['income'] += $t->amount;
        } else {
            $out[$k]['expense'] += $t->amount;
            $out[$k]['cat'][$t->category_id] = ($out[$k]['cat'][$t->category_id] ?? 0) + $t->amount;
        }
    }
    $result = [];
    for ($m = $from->startOfMonth(); $m->lte($to); $m = $m->addMonth()) {
        $result[$m->format('Y-m')] = $out[$m->format('Y-m')] ?? ['expense' => 0, 'income' => 0, 'cat' => []];
    }

    return $result;
}

it('returns the same numbers cached and uncached across five years', function () {
    [$u, , , $start] = agingFixture();
    $svc = app(MonthlyTotals::class);
    $to = C::now();

    $first = $svc->months($u, 'personal', $start, $to);
    $second = $svc->months($u, 'personal', $start, $to); // old months now come from the cache

    expect($first)->toBe(directMonths($u, $start, $to))->and($second)->toBe($first);
});

it('caches old months only, never recent ones', function () {
    [$u, , , $start] = agingFixture();
    app(MonthlyTotals::class)->months($u, 'personal', $start, C::now());

    $lastOld = MonthlyTotals::cutoff()->subMonth()->format('Y-m');
    $v = Cache::get("agg-ver:user:{$u->id}", 1); // the fixture's old rows already bumped it
    expect(Cache::has("agg:user:{$u->id}:v{$v}:".$start->format('Y-m')))->toBeTrue()
        ->and(Cache::has("agg:user:{$u->id}:v{$v}:{$lastOld}"))->toBeTrue()
        ->and(Cache::has("agg:user:{$u->id}:v{$v}:".MonthlyTotals::cutoff()->format('Y-m')))->toBeFalse()
        ->and(Cache::has("agg:user:{$u->id}:v{$v}:".C::now()->format('Y-m')))->toBeFalse();
});

it('reads a fully old range with no queries once cached, and recent ranges with one', function () {
    [$u, , , $start] = agingFixture();
    $svc = app(MonthlyTotals::class);
    $oldTo = MonthlyTotals::cutoff()->subMonth();
    $svc->months($u, 'personal', $start, $oldTo);

    DB::enableQueryLog();
    $svc->months($u, 'personal', $start, $oldTo);
    expect(DB::getQueryLog())->toHaveCount(0);

    DB::flushQueryLog();
    $svc->months($u, 'personal', $oldTo->addMonth(), C::now());
    expect(DB::getQueryLog())->toHaveCount(1);
});

it('updates totals when an old transaction is edited, moved or deleted', function () {
    [$u, $food, , $start] = agingFixture();
    $svc = app(MonthlyTotals::class);
    $key = $start->format('Y-m');
    $totals = fn () => $svc->months($u, 'personal', $start, $start)[$key];
    $before = $totals();
    $t = Transaction::where('created_by', $u->id)->where('category_id', $food->id)->whereDate('date', $start->toDateString())->first();
    expect($t->amount)->toBe(1000);

    $t->update(['amount' => 1777]);
    expect($totals()['expense'])->toBe($before['expense'] + 777)->and($totals()['cat'][$food->id])->toBe($before['cat'][$food->id] + 777);

    $t->update(['date' => C::now()->toDateString()]); // old -> recent: the old month loses it
    expect($totals()['expense'])->toBe($before['expense'] - 1000);

    $t->update(['date' => $start->toDateString()]);
    expect($totals()['expense'])->toBe($before['expense'] + 777);

    $t->delete();
    expect($totals()['expense'])->toBe($before['expense'] - 1000);
});

it('updates totals when a recent transaction is moved into an old month', function () {
    [$u, $food, , $start] = agingFixture();
    $svc = app(MonthlyTotals::class);
    $key = $start->format('Y-m');
    $before = $svc->months($u, 'personal', $start, $start)[$key]['expense'];

    $t = makeTxn(['created_by' => $u->id, 'category_id' => $food->id, 'amount' => 123, 'date' => C::now()->toDateString()]);
    $t->update(['date' => $start->toDateString()]);

    expect($svc->months($u, 'personal', $start, $start)[$key]['expense'])->toBe($before + 123);
});

it('updates totals after an import containing old rows, and leaves other holders alone', function () {
    [$u, , , $start] = agingFixture();
    $other = User::factory()->create();
    $svc = app(MonthlyTotals::class);
    $key = $start->format('Y-m');
    $before = $svc->months($u, 'personal', $start, $start)[$key]['expense'];

    $row = ['row' => 1, 'error' => null, 'data' => ['date' => $start->toDateString(), 'amount' => 4321, 'type' => 'expense', 'category' => 'Fruits', 'account' => '', 'description' => 'x', 'note' => null]];
    app(RunImport::class)->handle($u, 'personal', [$row]);

    expect($svc->months($u, 'personal', $start, $start)[$key]['expense'])->toBe($before + 4321)
        ->and(Cache::get("agg-ver:user:{$other->id}"))->toBeNull();
});

it('keys family aggregates by household and matches direct sums', function () {
    [$h, $a, $b] = makeFamily();
    $cat = makeCategory($h);
    $old = C::now()->subYears(5)->startOfMonth();
    foreach ([$a, $b] as $member) {
        makeTxn(['created_by' => $member->id, 'scope' => 'family', 'household_id' => $h->id, 'category_id' => $cat->id, 'amount' => 500, 'date' => $old->toDateString()]);
    }
    makeTxn(['created_by' => $a->id, 'category_id' => makeCategory($a)->id, 'amount' => 9999, 'date' => $old->toDateString()]);

    $svc = app(MonthlyTotals::class);
    $svc->months($a, 'family', $old, $old);

    expect($svc->months($b, 'family', $old, $old)[$old->format('Y-m')]['expense'])->toBe(1000)
        ->and(Cache::has("agg:household:{$h->id}:v".Cache::get("agg-ver:household:{$h->id}", 1).':'.$old->format('Y-m')))->toBeTrue();
});
