<?php

use App\Support\Period;
use Carbon\CarbonImmutable as C;

it('weeks start on Monday, including across year end', function () {
    $w = Period::week(C::parse('2026-12-31'));
    expect($w->from->toDateString())->toBe('2026-12-28')->and($w->to->toDateString())->toBe('2027-01-03')
        ->and($w->label())->toBe('28 DEC')
        ->and(Period::week(C::parse('2026-12-28'))->from->toDateString())->toBe('2026-12-28')
        ->and(Period::week(C::parse('2026-12-27'))->from->toDateString())->toBe('2026-12-21');
});

it('builds month and year bounds and labels', function () {
    $m = Period::month(C::parse('2026-02-15'));
    expect($m->from->toDateString())->toBe('2026-02-01')->and($m->to->toDateString())->toBe('2026-02-28')
        ->and($m->label())->toBe("FEB '26")
        ->and(Period::month(C::parse('2026-12-05'))->label())->toBe("DEC '26");
    $y = Period::year(C::parse('2026-07-01'));
    expect($y->from->toDateString())->toBe('2026-01-01')->and($y->to->toDateString())->toBe('2026-12-31')->and($y->label())->toBe('2026');
});

it('puts Jan-Mar in the previous financial year', function () {
    $fy = Period::fy(C::parse('2027-02-10'));
    expect($fy->from->toDateString())->toBe('2026-04-01')->and($fy->to->toDateString())->toBe('2027-03-31')
        ->and($fy->title())->toBe('Apr 26 - Mar 27')
        ->and(Period::fy(C::parse('2026-04-01'))->from->toDateString())->toBe('2026-04-01')
        ->and(Period::fy(C::parse('2026-03-31'))->from->toDateString())->toBe('2025-04-01');
});

it('builds a 6 period series ending at the selected period', function () {
    $labels = fn (Period $p) => array_map(fn ($x) => $x->label(), $p->series());
    expect($labels(Period::week(C::parse('2026-12-31'))))->toBe(['23 NOV', '30 NOV', '07 DEC', '14 DEC', '21 DEC', '28 DEC'])
        ->and($labels(Period::month(C::parse('2026-03-01'))))->toBe(["OCT '25", "NOV '25", "DEC '25", "JAN '26", "FEB '26", "MAR '26"])
        ->and($labels(Period::year(C::parse('2026-01-01'))))->toBe(['2021', '2022', '2023', '2024', '2025', '2026'])
        ->and($labels(Period::fy(C::parse('2026-05-01'))))->toBe(['21-22', '22-23', '23-24', '24-25', '25-26', '26-27']);
});

it('round-trips through the query string', function () {
    foreach ([Period::week(C::parse('2026-12-31')), Period::month(C::parse('2026-06-01')), Period::year(C::parse('2026-06-01')),
        Period::fy(C::parse('2027-01-01')), Period::range(C::parse('2026-01-05'), C::parse('2026-02-10')), Period::all()] as $p) {
        $back = Period::fromQuery($p->query());
        expect([$back->kind, $back->from->toDateString(), $back->to->toDateString()])->toBe([$p->kind, $p->from->toDateString(), $p->to->toDateString()]);
    }
});

it('falls back to the current month on bad input and reads the legacy month param', function () {
    $now = C::parse('2026-06-15');
    expect(Period::fromQuery(['view' => 'monthly', 'period' => '2026-13'], $now)->from->toDateString())->toBe('2026-06-01')
        ->and(Period::fromQuery(['view' => 'weekly', 'period' => '2026-02-31'], $now)->kind)->toBe('week')
        ->and(Period::fromQuery(['view' => ['x']], $now)->kind)->toBe('month')
        ->and(Period::fromQuery(['month' => '2026-03'], $now)->from->toDateString())->toBe('2026-03-01')
        ->and(Period::fromQuery(['view' => 'weekly', 'from' => '2026-01-01', 'to' => '2026-01-31'], $now)->kind)->toBe('range')
        ->and(Period::fromQuery(['from' => '2026-02-10', 'to' => '2026-01-01'], $now)->from->toDateString())->toBe('2026-01-01');
});

it('shifts to neighbours and a range by its own length', function () {
    expect(Period::month(C::parse('2026-03-31'))->shift(-1)->from->toDateString())->toBe('2026-02-01')
        ->and(Period::fy(C::parse('2026-05-01'))->shift(-1)->title())->toBe('Apr 25 - Mar 26');
    $prev = Period::range(C::parse('2026-01-11'), C::parse('2026-01-20'))->shift(-1);
    expect($prev->from->toDateString())->toBe('2026-01-01')->and($prev->to->toDateString())->toBe('2026-01-10')
        ->and(Period::all()->shift(-1))->toBeNull();
});
