<?php

use App\Actions\Transaction\SaveTransaction;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Validation\ValidationException;

it('toggles modules without deleting anything', function () {
    $u = User::factory()->create();
    $this->actingAs($u)->patch('/settings/modules', ['income_enabled' => '0', 'bills_enabled' => '0', 'goals_enabled' => '0'])->assertRedirect();
    $u->refresh();
    expect($u->income_enabled)->toBeFalse()->and($u->bills_enabled)->toBeFalse()->and($u->goals_enabled)->toBeFalse()->and($u->accounts_enabled)->toBeTrue();
    $this->actingAs($u)->patch('/settings/modules', ['income_enabled' => '1']);
    expect($u->fresh()->income_enabled)->toBeTrue()->and($u->fresh()->bills_enabled)->toBeFalse();
});

it('redirects gated routes when the module is off', function (string $module, string $url) {
    $u = User::factory()->create(["{$module}_enabled" => false]);
    $this->actingAs($u)->get($url)->assertRedirect(route('settings.show'));
    $on = User::factory()->create();
    $this->actingAs($on)->get($url)->assertOk();
})->with([['bills', '/bills'], ['goals', '/goals'], ['accounts', '/accounts']]);

it('blocks bill pay and goal contributions when off', function () {
    $u = User::factory()->create();
    $this->actingAs($u)->post('/bills', ['scope' => 'personal', 'name' => 'B', 'amount' => '10', 'category_id' => makeCategory($u)->id, 'frequency' => 'monthly', 'start_date' => '2027-01-31']);
    $this->actingAs($u)->post('/goals', ['scope' => 'personal', 'name' => 'G', 'target_amount' => '100', 'icon' => 'car', 'color' => config('money.colors')[1]]);
    $u->forceFill(['bills_enabled' => false, 'goals_enabled' => false])->save();
    $this->actingAs($u)->post('/bills/'.\App\Models\Bill::first()->id.'/pay', [])->assertRedirect(route('settings.show'));
    $this->actingAs($u)->post('/goals/'.\App\Models\Goal::first()->id.'/contributions', [])->assertRedirect(route('settings.show'));
});

it('rejects income transactions when income is off', function () {
    $u = User::factory()->create(['income_enabled' => false]);
    $c = makeCategory($u, 'income');
    $this->actingAs($u)->post('/transactions', txnData(['type' => 'income', 'category_id' => $c->id]))->assertSessionHasErrors('type');
    expect(Transaction::count())->toBe(0);
});

it('hides disabled module links and income UI', function () {
    $u = User::factory()->create(['income_enabled' => false, 'bills_enabled' => false, 'goals_enabled' => false]);
    $this->actingAs($u)->get('/dashboard')->assertOk()->assertDontSee(route('bills.index'))->assertDontSee(route('goals.index'))->assertDontSee('Bills Due');
    $this->actingAs($u)->get('/transactions')->assertOk()->assertDontSee('Balance');
    $this->actingAs($u)->get('/transactions/create')->assertOk()->assertDontSee('Income');
    $on = User::factory()->create();
    $this->actingAs($on)->get('/dashboard')->assertSee('Bills Due');
});
