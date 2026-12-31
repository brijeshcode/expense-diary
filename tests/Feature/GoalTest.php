<?php

use App\Models\Goal;
use App\Models\Household;
use App\Models\User;
use Carbon\Carbon;

function makeGoal(User|Household $holder, array $o = []): Goal
{
    return Goal::create($o + [
        'user_id' => $holder instanceof User ? $holder->id : null,
        'household_id' => $holder instanceof User ? null : $holder->id,
        'name' => 'Trip', 'target_amount' => 1000000, 'icon' => 'plane', 'color' => '#ef4444',
    ]);
}

it('computes progress in basis points, clamped', function (int $saved, int $target, int $bp) {
    expect(Goal::progressBp($saved, $target))->toBe($bp);
})->with([[0, 1000, 0], [333, 1000, 3330], [1, 3, 3333], [2000, 1000, 10000], [-5, 1000, 0]]);

it('computes the monthly amount needed, ceil over remaining months, min 1', function () {
    $today = Carbon::parse('2027-01-15');

    expect(Goal::neededPerMonth(0, 1000000, Carbon::parse('2027-07-01'), $today))->toBe(166667)   // 6 months
        ->and(Goal::neededPerMonth(100, 1000, Carbon::parse('2027-01-31'), $today))->toBe(900)    // same month -> 1
        ->and(Goal::neededPerMonth(100, 1000, Carbon::parse('2026-12-01'), $today))->toBe(900)    // past -> 1
        ->and(Goal::neededPerMonth(1000, 1000, Carbon::parse('2027-07-01'), $today))->toBeNull()  // reached
        ->and(Goal::neededPerMonth(0, 1000, null, $today))->toBeNull();
});

it('creates a personal and a family goal in the right holder', function () {
    [$h, $a] = makeFamily();
    $data = ['name' => 'Car', 'target_amount' => '5,00,000', 'icon' => 'car', 'color' => config('money.colors')[1]];

    $this->actingAs($a)->post('/goals', $data + ['scope' => 'personal'])->assertRedirect();
    $this->actingAs($a)->post('/goals', $data + ['scope' => 'family'])->assertRedirect();

    $personal = Goal::whereNotNull('user_id')->first();
    $family = Goal::whereNotNull('household_id')->first();
    expect($personal->user_id)->toBe($a->id)->and($personal->household_id)->toBeNull()->and($personal->target_amount)->toBe(50000000)
        ->and($family->household_id)->toBe($h->id)->and($family->user_id)->toBeNull();
    $this->actingAs($a)->post('/goals', ['scope' => 'personal', 'name' => 'x', 'target_amount' => '0', 'icon' => 'car', 'color' => config('money.colors')[1]])->assertSessionHasErrors('target_amount');
});

it('adds contributions, sums them and limits withdrawals to what is saved', function () {
    $u = User::factory()->create();
    $goal = makeGoal($u);
    $post = fn (string $kind, string $amount) => $this->actingAs($u)->post("/goals/{$goal->id}/contributions", ['kind' => $kind, 'amount' => $amount, 'date' => '2027-01-10']);

    $post('add', '1000')->assertRedirect();
    $post('add', '500.50')->assertRedirect();
    $post('withdraw', '300')->assertSessionHasNoErrors();
    expect($goal->savedTotal())->toBe(120050);

    $post('withdraw', '1200.51')->assertSessionHasErrors('amount');
    expect($goal->savedTotal())->toBe(120050);

    $post('withdraw', '1200.50')->assertSessionHasNoErrors();
    expect($goal->savedTotal())->toBe(0);
    $this->actingAs($u)->get("/goals/{$goal->id}")->assertOk()->assertSee('not transactions');
});

it('shows progress on the dashboard for the top 3 active goals only', function () {
    $u = User::factory()->create();
    foreach (range(1, 4) as $i) {
        makeGoal($u, ['name' => "G$i"]);
    }
    makeGoal($u, ['name' => 'Old', 'archived' => true]);
    $first = Goal::first();
    $first->contributions()->create(['amount' => 250000, 'date' => '2027-01-01', 'added_by' => $u->id]);

    $this->actingAs($u)->get('/dashboard')->assertViewHas('topGoals', fn ($g) => $g->count() === 3 && $g->first()->bp === 2500 && $g->first()->savedAmount === 250000);
});

it('scopes goals: members share family goals, outsiders and other users are refused', function () {
    [$h, $a, $b] = makeFamily();
    $outsider = User::factory()->create();
    $family = makeGoal($h);
    $personal = makeGoal($a);

    $this->actingAs($b)->get("/goals/{$family->id}")->assertOk();
    $this->actingAs($b)->post("/goals/{$family->id}/contributions", ['kind' => 'add', 'amount' => '10', 'date' => '2027-01-10'])->assertRedirect();
    expect($family->contributions()->first()->added_by)->toBe($b->id);

    foreach ([$family, $personal] as $goal) {
        $this->actingAs($outsider)->get("/goals/{$goal->id}")->assertForbidden();
        $this->actingAs($outsider)->put("/goals/{$goal->id}", [])->assertForbidden();
        $this->actingAs($outsider)->delete("/goals/{$goal->id}")->assertForbidden();
        $this->actingAs($outsider)->post("/goals/{$goal->id}/contributions", ['kind' => 'add', 'amount' => '10', 'date' => '2027-01-10'])->assertForbidden();
    }
    $this->actingAs($b)->get("/goals/{$personal->id}")->assertForbidden();
    $this->actingAs($outsider)->get('/goals?scope=family')->assertRedirect('/family');
    $this->actingAs($a)->get('/goals')->assertOk()->assertSee('Trip');
});

it('archives and deletes a goal', function () {
    $u = User::factory()->create();
    $goal = makeGoal($u);

    $this->actingAs($u)->put("/goals/{$goal->id}", ['name' => 'Trip', 'target_amount' => '100', 'icon' => 'plane', 'color' => config('money.colors')[0], 'archived' => '1'])->assertRedirect();
    expect($goal->fresh()->archived)->toBeTrue();
    $this->actingAs($u)->delete("/goals/{$goal->id}")->assertRedirect();
    expect(Goal::count())->toBe(0);
});
