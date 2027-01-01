<?php

use App\Actions\Transaction\SaveTransaction;
use App\Models\User;
use App\Support\Money;

function save(User $user, array $data)
{
    return app(SaveTransaction::class)->handle($user, $data);
}

function paise(string $amount): int
{
    return Money::parse($amount);
}

it('computes balance from opening, income, expense and transfers', function () {
    $user = User::factory()->create();
    $bank = makeAccount($user, 100000);
    $cash = makeAccount($user, 0);
    $expense = makeCategory($user, 'expense');
    $income = makeCategory($user, 'income');

    save($user, txnData(['type' => 'income', 'amount' => paise('500.50'), 'account_id' => $bank->id, 'category_id' => $income->id]));
    save($user, txnData(['type' => 'expense', 'amount' => paise('200'), 'account_id' => $bank->id, 'category_id' => $expense->id]));
    save($user, txnData(['type' => 'transfer', 'amount' => paise('300'), 'account_id' => $bank->id, 'to_account_id' => $cash->id]));

    expect($bank->balance())->toBe(100000 + 50050 - 20000 - 30000)
        ->and($cash->balance())->toBe(30000);
});

it('deducts a family expense from the payer own account', function () {
    [$household, $a, $b] = makeFamily();
    $accA = makeAccount($a, 100000);
    $accB = makeAccount($b, 100000);
    $cat = makeCategory($household, 'expense');

    save($a, txnData(['scope' => 'family', 'amount' => paise('250'), 'account_id' => $accA->id, 'category_id' => $cat->id]));

    expect($accA->balance())->toBe(75000)->and($accB->balance())->toBe(100000);
});

it('supports a negative opening balance', function () {
    $card = makeAccount(User::factory()->create(), -500000);
    expect($card->balance())->toBe(-500000);
});

it('shows balances on the accounts page', function () {
    $user = User::factory()->create();
    makeAccount($user, 123456);
    $this->actingAs($user)->get('/accounts')->assertOk()->assertSee('₹1,234.56');
});
