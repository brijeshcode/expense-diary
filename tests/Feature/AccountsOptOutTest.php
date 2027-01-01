<?php

use App\Actions\Bill\SaveBill;
use App\Actions\Import\RunImport;
use App\Models\Account;
use App\Models\Transaction;
use App\Models\User;

function noAccountsUser(): User
{
    return User::factory()->create(['accounts_enabled' => false]);
}

it('toggles accounts in settings without touching accounts or transactions', function () {
    $u = User::factory()->create();
    $acc = makeAccount($u);
    $t = makeTxn(['created_by' => $u->id, 'category_id' => makeCategory($u)->id, 'account_id' => $acc->id]);

    $this->actingAs($u)->patch('/settings/accounts', ['accounts_enabled' => '0'])->assertRedirect();
    expect($u->fresh()->accounts_enabled)->toBeFalse()->and(Account::count())->toBe(1)->and($t->fresh()->account_id)->toBe($acc->id);

    $this->actingAs($u)->patch('/settings/accounts', ['accounts_enabled' => '1']);
    expect($u->fresh()->accounts_enabled)->toBeTrue();
    $this->actingAs($u)->get('/settings')->assertOk()->assertSee('Track accounts');
});

it('hides the accounts link and redirects /accounts to settings with a hint', function () {
    $u = noAccountsUser();

    $this->actingAs($u)->get('/settings')->assertOk()->assertDontSee(route('accounts.index'));
    $this->actingAs($u)->get('/accounts')->assertRedirect(route('settings.show'))->assertSessionHas('status', 'Enable accounts in Settings.');
    $this->actingAs($u)->post('/accounts', ['name' => 'X'])->assertRedirect(route('settings.show'));

    $this->actingAs(User::factory()->create())->get('/settings')->assertSee(route('accounts.index'));
});

it('ignores the account when saving and keeps an existing link on edit', function () {
    $u = noAccountsUser();
    $acc = makeAccount($u);
    $cat = makeCategory($u);

    $this->actingAs($u)->post('/transactions', txnData(['account_id' => $acc->id, 'category_id' => $cat->id]))->assertSessionHasNoErrors();
    expect(Transaction::first()->account_id)->toBeNull();

    $linked = makeTxn(['created_by' => $u->id, 'category_id' => $cat->id, 'account_id' => $acc->id]);
    $this->actingAs($u)->put("/transactions/{$linked->id}", txnData(['amount' => '5.00', 'category_id' => $cat->id]))->assertSessionHasNoErrors();
    expect($linked->fresh()->account_id)->toBe($acc->id)->and($linked->fresh()->amount)->toBe(500);
});

it('rejects transfers when accounts are off', function () {
    $u = noAccountsUser();
    [$a, $b] = [makeAccount($u), makeAccount($u)];

    $this->actingAs($u)->post('/transactions', txnData(['type' => 'transfer', 'account_id' => $a->id, 'to_account_id' => $b->id]))
        ->assertSessionHasErrors('type');
    expect(Transaction::count())->toBe(0);
});

it('hides the transfer type filter and ignores type=transfer when accounts are off', function () {
    $u = noAccountsUser();
    makeTxn(['created_by' => $u->id, 'category_id' => makeCategory($u)->id, 'type' => 'income', 'description' => 'Salary']);

    $this->actingAs($u)->get('/transactions')->assertOk()->assertDontSee('value="transfer"', false);
    $this->actingAs($u)->get('/transactions?type=transfer')->assertOk()->assertSee('Salary');
});

it('hides the account pickers, transfer tab, filter and balance card', function () {
    $u = noAccountsUser();
    makeAccount($u);

    $this->actingAs($u)->get('/transactions/create')->assertOk()->assertDontSee('Transfer')->assertDontSee('name="account_id"', false);
    $this->actingAs($u)->get('/transactions')->assertOk()->assertDontSee('f-account')->assertDontSee('Manage accounts');
    $this->actingAs($u)->get('/dashboard')->assertOk()->assertSee('Income this month')->assertDontSee('Account Balance');

    $on = User::factory()->create();
    makeAccount($on);
    $this->actingAs($on)->get('/transactions/create')->assertSee('Transfer');
    $this->actingAs($on)->get('/dashboard')->assertSee('Account Balance')->assertDontSee('Income this month');
});

it('shows only the category in list rows, and the payer account only when the payer tracks accounts', function () {
    [$h, $on, $off] = makeFamily();
    $off->forceFill(['accounts_enabled' => false])->save();
    $cat = makeCategory($h);
    $accOn = Account::factory()->create(['user_id' => $on->id, 'name' => 'HDFC Savings']);
    $accOff = Account::factory()->create(['user_id' => $off->id, 'name' => 'SBI Hidden']);
    foreach ([[$on, $accOn], [$off, $accOff]] as [$u, $acc]) {
        makeTxn(['created_by' => $u->id, 'scope' => 'family', 'household_id' => $h->id, 'category_id' => $cat->id, 'account_id' => $acc->id]);
    }

    $this->actingAs($off)->get('/family/transactions')->assertOk()->assertSee('HDFC Savings')->assertDontSee('SBI Hidden');
});

it('imports with no accounts and creates none when accounts are off', function () {
    $u = noAccountsUser();
    $row = ['row' => 1, 'error' => null, 'data' => ['date' => '2024-01-05', 'amount' => 2500, 'type' => 'expense', 'category' => 'Food', 'account' => 'HDFC', 'account_type' => 'bank', 'description' => 'x', 'note' => null]];

    $plan = app(RunImport::class)->plan($u, 'personal', [$row], true);
    $result = app(RunImport::class)->handle($u, 'personal', [$row], [], [], true);

    expect($plan['accounts'])->toBe([])->and($result['imported'])->toBe(1)
        ->and(Account::count())->toBe(0)->and(Transaction::first()->account_id)->toBeNull();
});

it('leaves bill payments without an account when accounts are off', function () {
    $u = noAccountsUser();
    $acc = makeAccount($u);
    $cat = makeCategory($u);
    $bill = app(SaveBill::class)->handle($u, 'personal', ['name' => 'Rent', 'amount' => 1000, 'category_id' => $cat->id, 'frequency' => 'monthly', 'start_date' => now()->toDateString()]);

    $this->actingAs($u)->post("/bills/{$bill->id}/pay", ['amount' => '10.00', 'date' => now()->toDateString(), 'account_id' => $acc->id])->assertSessionHasNoErrors();
    expect(Transaction::first()->account_id)->toBeNull();
});
