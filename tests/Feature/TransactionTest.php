<?php

use App\Models\Transaction;
use App\Models\User;

it('creates a personal expense through the web form and stores paise', function () {
    $user = User::factory()->create();
    $acc = makeAccount($user);
    $cat = makeCategory($user);

    $this->actingAs($user)->post('/transactions', txnData(['amount' => '1,234.5', 'account_id' => $acc->id, 'category_id' => $cat->id]))
        ->assertRedirect();

    $t = Transaction::first();
    expect($t->amount)->toBe(123450)->and($t->created_by)->toBe($user->id)->and($t->household_id)->toBeNull();
});

it('rejects invalid or zero amounts', function (string $amount) {
    $user = User::factory()->create();
    $acc = makeAccount($user);
    $cat = makeCategory($user);

    $this->actingAs($user)->post('/transactions', txnData(['amount' => $amount, 'account_id' => $acc->id, 'category_id' => $cat->id]))
        ->assertSessionHasErrors('amount');
    expect(Transaction::count())->toBe(0);
})->with(['0', '0.00', '-5', 'abc', '1.234']);

it('rejects another user account', function () {
    $user = User::factory()->create();
    $other = makeAccount(User::factory()->create());
    $cat = makeCategory($user);

    $this->actingAs($user)->post('/transactions', txnData(['account_id' => $other->id, 'category_id' => $cat->id]))
        ->assertSessionHasErrors('account_id');
    expect(Transaction::count())->toBe(0);
});

it('rejects another user category', function () {
    $user = User::factory()->create();
    $acc = makeAccount($user);
    $cat = makeCategory(User::factory()->create());

    $this->actingAs($user)->post('/transactions', txnData(['account_id' => $acc->id, 'category_id' => $cat->id]))
        ->assertSessionHasErrors('category_id');
});

it('rejects a category of the wrong type', function () {
    $user = User::factory()->create();
    $acc = makeAccount($user);

    $this->actingAs($user)->post('/transactions', txnData(['type' => 'income', 'account_id' => $acc->id, 'category_id' => makeCategory($user, 'expense')->id]))
        ->assertSessionHasErrors('category_id');
});

it('rejects a personal category on a family transaction and a family category on a personal one', function () {
    [$household, $a] = makeFamily();
    $acc = makeAccount($a);

    $this->actingAs($a)->post('/transactions', txnData(['scope' => 'family', 'account_id' => $acc->id, 'category_id' => makeCategory($a)->id]))
        ->assertSessionHasErrors('category_id');
    $this->actingAs($a)->post('/transactions', txnData(['scope' => 'personal', 'account_id' => $acc->id, 'category_id' => makeCategory($household)->id]))
        ->assertSessionHasErrors('category_id');
    expect(Transaction::count())->toBe(0);
});

it('rejects a category from another household', function () {
    [, $a] = makeFamily();
    [$otherHousehold] = makeFamily();
    $acc = makeAccount($a);

    $this->actingAs($a)->post('/transactions', txnData(['scope' => 'family', 'account_id' => $acc->id, 'category_id' => makeCategory($otherHousehold)->id]))
        ->assertSessionHasErrors('category_id');
});

it('sets the household server-side for family transactions and ignores a client household id', function () {
    [$household, $a] = makeFamily();
    [$other] = makeFamily();
    $acc = makeAccount($a);

    $this->actingAs($a)->post('/transactions', txnData(['scope' => 'family', 'household_id' => $other->id, 'account_id' => $acc->id, 'category_id' => makeCategory($household)->id]))
        ->assertRedirect();

    expect(Transaction::first()->household_id)->toBe($household->id);
});

it('rejects family scope for a non-member', function () {
    $user = User::factory()->create();
    [$household] = makeFamily();
    $acc = makeAccount($user);

    $this->actingAs($user)->post('/transactions', txnData(['scope' => 'family', 'account_id' => $acc->id, 'category_id' => makeCategory($household)->id]))
        ->assertSessionHasErrors();
    expect(Transaction::count())->toBe(0);
});

it('validates transfers', function () {
    [, $a] = makeFamily();
    $one = makeAccount($a);
    $two = makeAccount($a);
    $foreign = makeAccount(User::factory()->create());

    $post = fn (array $d) => $this->actingAs($a)->post('/transactions', txnData(['type' => 'transfer', 'account_id' => $one->id] + $d));

    $post(['to_account_id' => $one->id])->assertSessionHasErrors('to_account_id');
    $post(['to_account_id' => $foreign->id])->assertSessionHasErrors('to_account_id');
    $post(['to_account_id' => null])->assertSessionHasErrors('to_account_id');
    $post(['to_account_id' => $two->id, 'scope' => 'family'])->assertSessionHasErrors('scope');
    $post(['to_account_id' => $two->id, 'category_id' => makeCategory($a)->id])->assertRedirect();

    expect(Transaction::count())->toBe(1)->and(Transaction::first()->category_id)->toBeNull();
});

it('hides personal transactions from household members and shows family ones to all members', function () {
    [$household, $a, $b] = makeFamily();
    $acc = makeAccount($a);
    $personal = Transaction::create(txnData(['scope' => 'personal', 'amount' => 111, 'account_id' => $acc->id, 'category_id' => makeCategory($a)->id, 'created_by' => $a->id]));
    Transaction::create(txnData(['scope' => 'family', 'amount' => 222, 'account_id' => $acc->id, 'category_id' => makeCategory($household)->id, 'created_by' => $a->id, 'household_id' => $household->id]));

    $this->actingAs($b)->get('/family/transactions')->assertOk()->assertSee('₹2.22')->assertSee($a->name)->assertDontSee('₹1.11');
    $this->actingAs($b)->get('/dashboard')->assertOk()->assertDontSee('₹1.11');
    $this->actingAs($b)->get("/transactions/{$personal->id}/edit")->assertForbidden();
    $this->actingAs($a)->get('/dashboard')->assertSee('₹1.11')->assertDontSee('₹2.22');
});

it('does not show family transactions to a non-member', function () {
    [$household, $a] = makeFamily(1);
    $outsider = User::factory()->create();
    $acc = makeAccount($a);
    Transaction::create(txnData(['scope' => 'family', 'amount' => 222, 'account_id' => $acc->id, 'category_id' => makeCategory($household)->id, 'created_by' => $a->id, 'household_id' => $household->id]));

    $this->actingAs($outsider)->get('/family/transactions')->assertRedirect('/family');
});

it('lets only the creator edit or delete, even a household member', function () {
    [$household, $a, $b] = makeFamily();
    $acc = makeAccount($a);
    $cat = makeCategory($household);
    $t = Transaction::create(txnData(['scope' => 'family', 'account_id' => $acc->id, 'category_id' => $cat->id, 'created_by' => $a->id, 'household_id' => $household->id, 'amount' => 500]));
    $accB = makeAccount($b);

    $this->actingAs($b)->get("/transactions/{$t->id}/edit")->assertForbidden();
    $this->actingAs($b)->put("/transactions/{$t->id}", txnData(['scope' => 'family', 'account_id' => $accB->id, 'category_id' => $cat->id]))->assertForbidden();
    $this->actingAs($b)->delete("/transactions/{$t->id}")->assertForbidden();
    expect(Transaction::count())->toBe(1);

    $this->actingAs($a)->put("/transactions/{$t->id}", txnData(['scope' => 'family', 'amount' => '9.99', 'account_id' => $acc->id, 'category_id' => $cat->id]))->assertRedirect();
    expect($t->fresh()->amount)->toBe(999);
    $this->actingAs($a)->delete("/transactions/{$t->id}")->assertRedirect();
    expect(Transaction::count())->toBe(0);
});

it('renders the money pages', function () {
    [$household, $a] = makeFamily();
    $acc = makeAccount($a);
    $t = Transaction::create(txnData(['account_id' => $acc->id, 'category_id' => makeCategory($a)->id, 'created_by' => $a->id, 'amount' => 100]));

    foreach (['/dashboard', '/family/transactions', '/transactions/create', '/transactions/create?scope=family', "/transactions/{$t->id}/edit",
        '/accounts', '/accounts/create', "/accounts/{$acc->id}/edit", '/categories', '/categories/create', '/categories/create?scope=family'] as $url) {
        $this->actingAs($a)->get($url)->assertOk();
    }
});

it('creates income and expense without an account, personal and family', function () {
    [$household, $a] = makeFamily();

    $this->actingAs($a)->post('/transactions', txnData(['type' => 'expense', 'category_id' => makeCategory($a)->id]))->assertSessionHasNoErrors();
    $this->actingAs($a)->post('/transactions', txnData(['type' => 'income', 'category_id' => makeCategory($a, 'income')->id]))->assertSessionHasNoErrors();
    $this->actingAs($a)->post('/transactions', txnData(['scope' => 'family', 'category_id' => makeCategory($household, 'expense')->id]))->assertSessionHasNoErrors();

    expect(Transaction::count())->toBe(3)->and(Transaction::whereNotNull('account_id')->count())->toBe(0);
});

it('lets a user with no accounts add an expense and see the form', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get('/transactions/create')->assertOk();
    $this->actingAs($user)->post('/transactions', txnData(['category_id' => makeCategory($user)->id]))->assertRedirect();
    $this->actingAs($user)->get('/dashboard')->assertOk();
    expect(Transaction::count())->toBe(1);
});

it('does not change any balance for account-less transactions', function () {
    $user = User::factory()->create();
    $acc = makeAccount($user);
    $before = $acc->balance();
    $this->actingAs($user)->post('/transactions', txnData(['category_id' => makeCategory($user)->id]));
    expect($acc->balance())->toBe($before);
});

it('still requires both accounts for a transfer', function () {
    $user = User::factory()->create();
    $acc = makeAccount($user);
    $this->actingAs($user)->post('/transactions', txnData(['type' => 'transfer']))->assertSessionHasErrors('account_id');
    $this->actingAs($user)->post('/transactions', txnData(['type' => 'transfer', 'account_id' => $acc->id]))->assertSessionHasErrors('to_account_id');
});

it('rejects archived accounts for new transactions', function () {
    $user = User::factory()->create();
    $archived = makeAccount($user);
    $archived->update(['archived' => true]);
    $ok = makeAccount($user);
    $cat = makeCategory($user);

    $this->actingAs($user)->post('/transactions', txnData(['account_id' => $archived->id, 'category_id' => $cat->id]))->assertSessionHasErrors('account_id');
    $this->actingAs($user)->post('/transactions', txnData(['type' => 'transfer', 'account_id' => $ok->id, 'to_account_id' => $archived->id]))->assertSessionHasErrors('to_account_id');
    expect(Transaction::count())->toBe(0);
});

it('stores a description', function () {
    $user = User::factory()->create();
    $cat = makeCategory($user);

    $this->actingAs($user)->post('/transactions', txnData(['category_id' => $cat->id, 'description' => 'Big Bazaar']))->assertRedirect();
    expect(Transaction::first()->description)->toBe('Big Bazaar');
    $this->actingAs($user)->post('/transactions', txnData(['category_id' => $cat->id, 'description' => str_repeat('a', 121)]))->assertSessionHasErrors('description');
});

it('requires two accounts for a transfer and disables the tab otherwise', function () {
    $user = User::factory()->create();
    $one = makeAccount($user);

    $this->actingAs($user)->get('/transactions/create')->assertSee('Add two accounts to transfer');
    $this->actingAs($user)->post('/transactions', txnData(['type' => 'transfer', 'account_id' => $one->id]))->assertSessionHasErrors('to_account_id');

    makeAccount($user);
    $this->actingAs($user)->get('/transactions/create')->assertDontSee('Add two accounts to transfer');
});

it('suggests only own past descriptions with their last category', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $food = makeCategory($user);
    $mine = fn (array $o) => makeTxn($o + ['created_by' => $user->id, 'category_id' => $food->id, 'type' => 'expense', 'scope' => 'personal']);
    $mine(['description' => 'Big Bazaar', 'date' => now()->subDay()]);
    $mine(['description' => 'Big Bazaar', 'date' => now()]);
    $mine(['description' => 'Bigfoot Cafe']);
    makeTxn(['created_by' => $other->id, 'category_id' => makeCategory($other)->id, 'type' => 'expense', 'scope' => 'personal', 'description' => 'Big Secret']);

    $res = $this->actingAs($user)->getJson('/transactions/suggestions?q=big&scope=personal&type=expense')->assertOk();
    expect(collect($res->json())->pluck('description')->sort()->values()->all())->toBe(['Big Bazaar', 'Bigfoot Cafe'])
        ->and($res->json('0.category_id'))->toBe($food->id);
    $this->actingAs($user)->getJson('/transactions/suggestions?q=big&scope=family&type=expense')->assertOk()->assertExactJson([]);
});

it('does not leak other households descriptions', function () {
    [$h1, $a, $b] = makeFamily();
    [$h2, $c] = makeFamily(1);
    $mk = fn ($h, $u, $d) => makeTxn(['created_by' => $u->id, 'household_id' => $h->id, 'category_id' => makeCategory($h)->id, 'type' => 'expense', 'scope' => 'family', 'description' => $d]);
    $mk($h1, $b, 'Shared Mart');
    $mk($h2, $c, 'Shared Secret');
    makeTxn(['created_by' => $b->id, 'category_id' => makeCategory($b)->id, 'type' => 'expense', 'scope' => 'personal', 'description' => 'Shared Private']);

    $res = $this->actingAs($a)->getJson('/transactions/suggestions?q=shared&scope=family&type=expense')->assertOk();
    expect(collect($res->json())->pluck('description')->all())->toBe(['Shared Mart']);
    $this->actingAs($a)->getJson('/transactions/suggestions?q=shared&scope=personal&type=expense')->assertExactJson([]);
});

it('lists all months newest first with full month totals, across pages', function () {
    $u = User::factory()->create();
    $acc = makeAccount($u);
    $cat = makeCategory($u);
    $base = ['created_by' => $u->id, 'account_id' => $acc->id, 'category_id' => $cat->id, 'amount' => 100];
    foreach (range(1, 55) as $i) {
        makeTxn($base + ['date' => '2026-12-'.str_pad((string) (($i % 28) + 1), 2, '0', STR_PAD_LEFT)]);
    }
    makeTxn(array_merge($base, ['date' => '2026-11-05', 'amount' => 25000]));
    makeTxn(array_merge($base, ['date' => '2026-11-06', 'amount' => 5000, 'type' => 'income']));
    makeTxn(array_merge($base, ['date' => '2026-11-07', 'amount' => 50000]));

    $page1 = $this->actingAs($u)->get('/transactions')->assertOk();
    $page1->assertSee('DEC 2026')->assertDontSee('NOV 2026')->assertSee('₹55')->assertSee('Load more');

    $frag = $this->actingAs($u)->get('/transactions?page=2&after=2026-12&fragment=1')->assertOk();
    $frag->assertDontSee('<html', false)->assertDontSee('DEC 2026')->assertSee('NOV 2026')->assertSee('₹750');
    expect($frag->headers->get('X-Next-Url'))->toBe('');

    $this->actingAs($u)->get('/transactions?page=2&after=2026-12', ['X-Requested-With' => 'XMLHttpRequest'])->assertDontSee('<html', false);
    $this->actingAs($u)->get('/transactions?month=2026-11')->assertDontSee('DEC 2026');
});

it('never shows other users transactions in the all view or fragment', function () {
    $u = User::factory()->create();
    $o = User::factory()->create();
    makeTxn(['created_by' => $o->id, 'account_id' => makeAccount($o)->id, 'category_id' => makeCategory($o)->id, 'description' => 'SecretOther', 'date' => '2026-03-01']);

    $this->actingAs($u)->get('/transactions')->assertDontSee('SecretOther')->assertDontSee('MAR 2026');
    $this->actingAs($u)->get('/transactions?fragment=1')->assertDontSee('SecretOther');
    $this->actingAs($u)->get('/family/transactions?fragment=1')->assertRedirect();
});

it('rejects future-dated transactions', function () {
    $user = User::factory()->create();
    $acc = makeAccount($user);
    $cat = makeCategory($user);

    $this->actingAs($user)->post('/transactions', txnData(['date' => now()->addDays(2)->format('Y-m-d'), 'account_id' => $acc->id, 'category_id' => $cat->id]))
        ->assertSessionHasErrors('date');
    expect(Transaction::count())->toBe(0);
});
