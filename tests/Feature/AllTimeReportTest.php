<?php

use App\Actions\Dashboard\BuildSummary;
use App\Actions\Dashboard\CategorySpend;
use App\Actions\Dashboard\PeriodSpend;
use App\Models\User;
use App\Support\Period;
use Carbon\CarbonImmutable as C;

function allTimeUser(): array
{
    $u = User::factory()->create();
    $fruits = makeCategory($u);
    $fuel = makeCategory($u);
    foreach (['2017-10-16' => 250, '2019-03-02' => 1000, '2024-06-10' => 4000] as $date => $amount) {
        makeTxn(['created_by' => $u->id, 'category_id' => $fruits->id, 'amount' => $amount, 'date' => $date]);
    }
    makeTxn(['created_by' => $u->id, 'category_id' => $fuel->id, 'amount' => 700, 'date' => '2018-01-05']);
    makeTxn(['created_by' => $u->id, 'category_id' => makeCategory($u, 'income')->id, 'type' => 'income', 'amount' => 9000, 'date' => '2018-01-06']);

    return [$u, $fruits, $fuel];
}

it('sums the whole history for the all-time summary with every category, counts and first date', function () {
    [$u, $fruits, $fuel] = allTimeUser();

    $r = app(BuildSummary::class)->handle($u, 'personal', Period::all());

    expect($r['spent'])->toBe(5950)->and($r['income'])->toBe(9000)->and($r['count'])->toBe(5)
        ->and($r['since']->format('M Y'))->toBe('Oct 2017')
        ->and(array_column($r['areas'], 'amount'))->toBe([5250, 700])
        ->and($r['areas'][0]['category']->id)->toBe($fruits->id)->and($r['areas'][0]['percent'])->toBe('88.23')->and($r['series'])->toBe([]);
});

it('shows the all-time page with category links, total-till-today and an All time button', function () {
    [$u, $fruits] = allTimeUser();

    $this->actingAs($u)->get('/summary?view=all')->assertOk()
        ->assertSee('5 transactions')->assertSee('Since Oct 2017')
        ->assertSee("Total spent on {$fruits->name} till today")
        ->assertSee(route('categories.spend', ['category' => $fruits, 'view' => 'all']), false)
        ->assertSee('All time');
});

it('builds the all-time category drilldown with yearly bars, averages and pagination', function () {
    [$u, $fruits] = allTimeUser();
    foreach (range(1, 60) as $i) {
        makeTxn(['created_by' => $u->id, 'category_id' => $fruits->id, 'amount' => 1, 'date' => '2024-07-01']);
    }

    $r = app(CategorySpend::class)->handle($u, $fruits, Period::all());

    expect($r['total'])->toBe(5310)->and($r['since']->format('M Y'))->toBe('Oct 2017')
        ->and($r['series'][0]['label'])->toBe('2017')->and(end($r['series'])['label'])->toBe((string) now()->year)
        ->and($r['series'][7]['total'])->toBe(4060)
        ->and($r['transactions'])->toHaveCount(50)->and($r['transactions']->total())->toBe(63)
        ->and($r['transactions']->first()->date->toDateString())->toBe('2024-07-01');

    $months = (now()->year - 2017) * 12 + now()->month - 10 + 1;
    expect($r['monthlyAvg'])->toBe(intdiv(5310, $months))->and($r['yearlyAvg'])->toBe(intdiv(5310 * 12, $months));

    $this->actingAs($u)->get("/categories/{$fruits->id}/spend?view=all")->assertOk()->assertSee('total since Oct 2017')->assertSee('Avg / month');
    $this->actingAs($u)->get("/categories/{$fruits->id}/spend?view=all&page=2")->assertOk();
    $this->actingAs($u)->get("/categories/{$fruits->id}/spend?view=yearly&period=2024")->assertOk();
    $this->actingAs($u)->get("/categories/{$fruits->id}/spend?view=fy&period=2023")->assertOk();
});

it('sizes the bar range: 6, 12, 24 or all back to the first transaction; weeks cap at 104', function () {
    [$u] = allTimeUser();
    $bars = fn (Period $p, string $range) => app(PeriodSpend::class)->handle($u, 'personal', $p, $range);
    $sel = Period::month(C::parse('2026-06-15'));

    expect(count($bars($sel, '6')))->toBe(6)->and(count($bars($sel, '12')))->toBe(12)->and(count($bars($sel, '24')))->toBe(24)
        ->and(count($bars($sel, 'all')))->toBe((2026 - 2017) * 12 + 6 - 10 + 1)->and($bars($sel, 'all')[0]['label'])->toBe("OCT '17")
        ->and(count($bars(Period::year(C::parse('2026-06-15')), 'all')))->toBe(10)
        ->and(count($bars(Period::week(C::parse('2026-06-15')), 'all')))->toBe(104)
        ->and(PeriodSpend::range('12'))->toBe('12')->and(PeriodSpend::range('99'))->toBe('6')->and(PeriodSpend::range(['x']))->toBe('6');
});

it('keeps the bars range on month switching and the selector', function () {
    [$u] = allTimeUser();

    $this->actingAs($u)->get('/dashboard?bars=12&month=2024-06')->assertOk()
        ->assertSee('bars=12&amp;month=2024-05', false)->assertSee('12M')->assertSee('24M');
    $this->actingAs($u)->get('/summary?bars=all&view=monthly&period=2024-06')->assertOk()
        ->assertSee('bars=all&amp;view=monthly&amp;period=2024-05', false);
    $this->actingAs($u)->get('/dashboard?bars=junk')->assertOk();
});
