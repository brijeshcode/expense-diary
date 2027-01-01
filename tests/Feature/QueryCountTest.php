<?php

use Illuminate\Support\Facades\DB;

// Upper bounds on queries per page, with 37 transactions across 12 months. Guards against N+1 regressions.
it('keeps heavy pages within a query budget', function (string $path, int $max) {
    $w = sampleWorld();
    $this->actingAs($w['a']);
    DB::enableQueryLog();
    $this->get($path)->assertOk();
    $n = count(DB::getQueryLog());

    expect($n)->toBeLessThanOrEqual($max, "$path ran $n queries");
})->with([
    ['/dashboard', 28], ['/family/dashboard', 40], ['/summary', 16], ['/summary?bars=all', 17], ['/transactions', 22], ['/family/transactions', 21],
    ['/budgets', 5], ['/bills', 6], ['/goals', 5], ['/categories', 5], ['/accounts', 8], ['/spend-areas', 26],
]);

it('does not add queries per transaction row', function () {
    $w = sampleWorld();
    $this->actingAs($w['a']);
    $count = function () {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/transactions?month=all')->assertOk();

        return count(DB::getQueryLog());
    };
    $before = $count();
    foreach (range(1, 20) as $i) {
        makeTxn(['created_by' => $w['a']->id, 'category_id' => $w['cat']->id, 'account_id' => $w['acc']->id]);
    }

    expect($count())->toBe($before);
});
