<?php

use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;

function accountPayload(array $overrides = []): array
{
    return $overrides + ['name' => 'HDFC', 'type' => 'bank', 'opening_balance' => '1,500.50', 'icon' => 'landmark', 'color' => '#3b82f6'];
}

it('creates an account for the authenticated user only, in paise', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($user)->post('/accounts', accountPayload(['user_id' => $other->id]))->assertRedirect('/accounts');

    $a = Account::first();
    expect($a->user_id)->toBe($user->id)->and($a->opening_balance)->toBe(150050);
});

it('accepts a negative opening balance and rejects junk', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/accounts', accountPayload(['opening_balance' => '-200']))->assertRedirect();
    expect(Account::first()->opening_balance)->toBe(-20000);
    $this->actingAs($user)->post('/accounts', accountPayload(['opening_balance' => 'abc']))->assertSessionHasErrors('opening_balance');
});

it('keeps accounts private to the owner', function () {
    $owner = User::factory()->create();
    $acc = makeAccount($owner);
    $intruder = User::factory()->create();

    $this->actingAs($intruder)->get("/accounts/{$acc->id}/edit")->assertForbidden();
    $this->actingAs($intruder)->put("/accounts/{$acc->id}", accountPayload())->assertForbidden();
    $this->actingAs($intruder)->delete("/accounts/{$acc->id}")->assertForbidden();
    $this->actingAs($intruder)->get('/accounts')->assertDontSee($acc->name);
});

it('blocks deleting an account with transactions', function () {
    $user = User::factory()->create();
    $acc = makeAccount($user);
    Transaction::create(txnData(['account_id' => $acc->id, 'category_id' => makeCategory($user)->id, 'created_by' => $user->id, 'amount' => 100]));

    $this->actingAs($user)->delete("/accounts/{$acc->id}")->assertSessionHasErrors('account');
    expect(Account::count())->toBe(1);
});
