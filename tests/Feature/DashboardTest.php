<?php

use App\Actions\Dashboard\BuildDashboard;
use App\Models\CategoryBudget;
use App\Models\User;
use Carbon\Carbon;

function dash(User $user, string $scope = 'personal', string $month = '2026-06'): array
{
    return app(BuildDashboard::class)->handle($user, $scope, Carbon::createFromFormat('!Y-m', $month));
}

function spend(User $u, int $amount, $category, string $date = '2026-06-10', string $scope = 'personal', ?int $household = null, string $type = 'expense'): void
{
    makeTxn(['type' => $type, 'scope' => $scope, 'amount' => $amount, 'date' => $date, 'created_by' => $u->id,
        'category_id' => $category->id, 'household_id' => $household]);
}

it('aggregates personal spend and excludes family, income and transfers', function () {
    [$h, $a, $b] = makeFamily();
    $cat = makeCategory($a);
    $fam = makeCategory($h);
    $acc = makeAccount($a);
    spend($a, 10000, $cat);
    spend($a, 5000, $cat, type: 'income');
    spend($a, 7000, $fam, scope: 'family', household: $h->id);
    spend($b, 3000, $fam, scope: 'family', household: $h->id);
    makeTxn(['type' => 'transfer', 'amount' => 9999, 'date' => '2026-06-10', 'created_by' => $a->id, 'account_id' => $acc->id, 'to_account_id' => makeAccount($a)->id]);
    spend($a, 4000, $cat, '2026-05-31');

    expect(dash($a)['spent'])->toBe(10000)
        ->and(dash($a, 'family')['spent'])->toBe(10000)
        ->and(dash($b)['spent'])->toBe(0);
});

it('computes budget left and over', function () {
    $u = User::factory()->create(['monthly_budget' => 100000]);
    $cat = makeCategory($u);
    spend($u, 30000, $cat);
    expect(dash($u))->toMatchArray(['budget' => 100000, 'left' => 70000, 'over' => false, 'ringBp' => 3000]);

    spend($u, 90000, $cat);
    expect(dash($u))->toMatchArray(['left' => -20000, 'over' => true, 'ringBp' => 10000]);

    $none = User::factory()->create();
    expect(dash($none))->toMatchArray(['budget' => null, 'left' => null, 'over' => false]);
});

it('exactly meeting the budget is not over', function () {
    $u = User::factory()->create(['monthly_budget' => 10000]);
    spend($u, 10000, makeCategory($u));
    expect(dash($u))->toMatchArray(['left' => 0, 'over' => false]);
});

it('counts days left for current, past and future months', function () {
    $d = app(BuildDashboard::class);
    $today = Carbon::parse('2026-06-10');
    expect($d->daysLeft(Carbon::parse('2026-06-01'), $today))->toBe(21)
        ->and($d->daysLeft(Carbon::parse('2026-05-01'), $today))->toBe(0)
        ->and($d->daysLeft(Carbon::parse('2026-07-01'), $today))->toBe(31)
        ->and($d->daysLeft(Carbon::parse('2026-06-01'), Carbon::parse('2026-06-30')))->toBe(1);
});

it('builds a 6 month series ending at the selected month, zero months included', function () {
    $u = User::factory()->create();
    $cat = makeCategory($u);
    spend($u, 1000, $cat, '2026-06-01');
    spend($u, 2000, $cat, '2026-03-31');
    spend($u, 9000, $cat, '2025-12-31');
    $this->travelTo(Carbon::parse('2026-06-15'));

    $series = dash($u)['series'];
    expect(collect($series)->map(fn ($p) => $p['period']->from->format('Y-m'))->all())->toBe(['2026-01', '2026-02', '2026-03', '2026-04', '2026-05', '2026-06'])
        ->and(collect($series)->pluck('total')->all())->toBe([0, 0, 2000, 0, 0, 1000]);
});

it('ends the trend at the current month when the selected month fits, else at the selected month', function () {
    $u = User::factory()->create();
    $this->travelTo(Carbon::parse('2026-12-15'));
    $months = fn (string $m) => collect(dash($u, month: $m)['series'])->map(fn ($p) => $p['period']->from->format('Y-m'))->all();

    expect($months('2026-08'))->toBe(['2026-07', '2026-08', '2026-09', '2026-10', '2026-11', '2026-12'])
        ->and(last($months('2026-03')))->toBe('2026-03')
        ->and(last($months('2027-02')))->toBe('2027-02');
});

it('ranks categories with integer percentages and month-over-month increase', function () {
    $u = User::factory()->create();
    $food = makeCategory($u);
    $fuel = makeCategory($u);
    spend($u, 20000, $food);
    spend($u, 10000, $fuel);
    spend($u, 15000, $food, '2026-05-10');
    spend($u, 10000, $fuel, '2026-05-10');

    $areas = dash($u)['areas'];
    expect($areas)->toHaveCount(2)
        ->and($areas[0]['category']->id)->toBe($food->id)
        ->and($areas[0]['percent'])->toBe('66.66')
        ->and($areas[0]['moreThanLast'])->toBe(5000)
        ->and($areas[1]['percent'])->toBe('33.33')
        ->and($areas[1]['moreThanLast'])->toBeNull();
});

it('raises category budget alerts at 80 and 100 percent', function () {
    $u = User::factory()->create();
    [$low, $amber, $red] = [makeCategory($u), makeCategory($u), makeCategory($u)];
    foreach ([[$low, 7900], [$amber, 8000], [$red, 10000]] as [$c, $s]) {
        CategoryBudget::create(['category_id' => $c->id, 'amount' => 10000]);
        spend($u, $s, $c);
    }

    $alerts = collect(dash($u)['alerts']);
    expect($alerts)->toHaveCount(2)
        ->and($alerts->firstWhere('level', 'red')['category']->id)->toBe($red->id)
        ->and($alerts->firstWhere('level', 'amber')['category']->id)->toBe($amber->id);
});

it('breaks family spend down per member', function () {
    [$h, $a, $b] = makeFamily();
    $cat = makeCategory($h);
    spend($a, 7500, $cat, scope: 'family', household: $h->id);
    spend($b, 2500, $cat, scope: 'family', household: $h->id);

    $members = dash($a, 'family')['members'];
    expect($members[0])->toMatchArray(['name' => $a->name, 'amount' => 7500, 'percent' => '75.00'])
        ->and($members[1])->toMatchArray(['amount' => 2500, 'percent' => '25.00']);
});

it('shows the dashboard pages', function () {
    [$h, $a] = makeFamily();
    $cat = makeCategory($a);
    spend($a, 12345, $cat);

    $this->actingAs($a)->get('/dashboard?month=2026-06')->assertOk()->assertSee('₹123.45')->assertSee('Set monthly budget');
    $this->actingAs($a)->get('/family/dashboard')->assertOk()->assertSee('Member-wise spend');
    $this->actingAs($a)->get('/spend-areas?month=2026-06')->assertOk()->assertSee($cat->name);
    $this->actingAs($a)->get('/transactions?month=2026-06')->assertOk();
});

it('keeps the family dashboard and areas away from non-members', function () {
    $outsider = User::factory()->create();
    $this->actingAs($outsider)->get('/family/dashboard')->assertRedirect('/family');
    $this->actingAs($outsider)->get('/spend-areas?scope=family')->assertRedirect('/family');
});

it('shows a category drilldown with its month total', function () {
    $u = User::factory()->create();
    $cat = makeCategory($u);
    $other = makeCategory($u);
    spend($u, 5000, $cat);
    spend($u, 1500, $cat, '2026-05-02');
    spend($u, 9999, $other);

    $this->actingAs($u)->get("/categories/{$cat->id}/spend?month=2026-06")->assertOk()->assertSee('₹50.00')->assertDontSee('₹99.99');
});

it('forbids the drilldown for other users and non-members', function () {
    [$h, $a] = makeFamily(1);
    $mine = makeCategory(User::factory()->create());
    $fam = makeCategory($h);
    $outsider = User::factory()->create();

    $this->actingAs($outsider)->get("/categories/{$mine->id}/spend")->assertForbidden();
    $this->actingAs($outsider)->get("/categories/{$fam->id}/spend")->assertForbidden();
    $this->actingAs($a)->get("/categories/{$fam->id}/spend")->assertOk();
});

it('sums expense per day, scoped to the user and type', function () {
    $u = User::factory()->create();
    $other = User::factory()->create();
    $cat = makeCategory($u);
    $inc = makeCategory($u, 'income');
    $day = now()->subDays(3)->toDateString();
    makeTxn(['created_by' => $u->id, 'category_id' => $cat->id, 'amount' => 1000, 'date' => $day]);
    makeTxn(['created_by' => $u->id, 'category_id' => $cat->id, 'amount' => 550, 'date' => $day]);
    makeTxn(['created_by' => $u->id, 'category_id' => $inc->id, 'type' => 'income', 'amount' => 9999, 'date' => $day]);
    makeTxn(['created_by' => $other->id, 'category_id' => makeCategory($other)->id, 'amount' => 7777, 'date' => $day]);
    makeTxn(['created_by' => $u->id, 'category_id' => $cat->id, 'amount' => 123, 'date' => now()->subYears(2)->toDateString()]);

    expect((new App\Actions\Dashboard\DailySpend)->handle($u, 'personal'))->toBe([$day => 1550]);
});

it('renders the daily spending heatmap with year tabs', function () {
    $u = User::factory()->create();
    makeTxn(['created_by' => $u->id, 'category_id' => makeCategory($u)->id, 'date' => '2025-03-10']);
    makeTxn(['created_by' => $u->id, 'category_id' => makeCategory($u)->id, 'date' => now()->toDateString()]);

    $this->actingAs($u)->get('/summary')->assertOk()->assertSee('Daily spending')->assertSee('Last 12 months')->assertSee('2025')->assertSee(now()->year);
    $this->actingAs($u)->get('/summary?heat=2025')->assertOk()->assertSee('Mon, 10 Mar 2025');
});
