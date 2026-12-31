<?php

use App\Models\Bill;
use App\Models\Household;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;

function makeBill(User|Household $holder, array $o = []): Bill
{
    return Bill::create($o + [
        'user_id' => $holder instanceof User ? $holder->id : null,
        'household_id' => $holder instanceof User ? null : $holder->id,
        'name' => 'Rent', 'amount' => 1500000, 'category_id' => makeCategory($holder)->id, 'frequency' => 'monthly',
        'due_day' => 31, 'start_date' => '2027-01-31', 'next_due_on' => '2027-01-31', 'active' => true,
    ]);
}

it('computes next due dates with month-end clamping', function (string $from, string $freq, int $day, ?string $expected) {
    $next = Bill::nextAfter(Carbon::parse($from), $freq, $day);
    expect($next?->toDateString())->toBe($expected);
})->with([
    'monthly 31 -> Feb' => ['2027-01-31', 'monthly', 31, '2027-02-28'],
    'monthly back to 31' => ['2027-02-28', 'monthly', 31, '2027-03-31'],
    'leap Feb' => ['2028-01-31', 'monthly', 31, '2028-02-29'],
    'quarterly' => ['2027-01-31', 'quarterly', 31, '2027-04-30'],
    'yearly leap day' => ['2028-02-29', 'yearly', 29, '2029-02-28'],
    'year rollover' => ['2027-12-15', 'monthly', 15, '2028-01-15'],
    'once' => ['2027-01-31', 'once', 31, null],
]);

it('classifies overdue, due soon and upcoming', function () {
    $u = User::factory()->create();
    $today = Carbon::parse('2027-03-10');
    $b = fn (string $d) => makeBill($u, ['next_due_on' => $d]);

    expect($b('2027-03-09')->status($today))->toBe('overdue')
        ->and($b('2027-03-10')->status($today))->toBe('soon')
        ->and($b('2027-03-17')->status($today))->toBe('soon')
        ->and($b('2027-03-18')->status($today))->toBe('upcoming');
});

it('creates a bill with next due on the start date, due day from it, and no account for family', function () {
    [$h, $a] = makeFamily();
    $cat = makeCategory($h);
    $acc = makeAccount($a);

    $this->actingAs($a)->post('/bills', [
        'scope' => 'family', 'name' => 'Electricity', 'amount' => '1,200.50', 'category_id' => $cat->id, 'account_id' => $acc->id,
        'frequency' => 'monthly', 'start_date' => '2027-01-31',
    ])->assertRedirect();

    $bill = Bill::first();
    expect($bill->household_id)->toBe($h->id)->and($bill->user_id)->toBeNull()->and($bill->amount)->toBe(120050)
        ->and($bill->due_day)->toBe(31)->and($bill->next_due_on->toDateString())->toBe('2027-01-31')->and($bill->account_id)->toBeNull();
});

it('rejects a category of the wrong scope or owner, and someone elses account', function () {
    $u = User::factory()->create();
    $other = User::factory()->create();
    $base = ['scope' => 'personal', 'name' => 'X', 'amount' => '10', 'frequency' => 'monthly', 'start_date' => '2027-01-01'];

    $this->actingAs($u)->post('/bills', $base + ['category_id' => makeCategory($other)->id])->assertSessionHasErrors('category_id');
    $this->actingAs($u)->post('/bills', $base + ['category_id' => makeCategory($u, 'income')->id])->assertSessionHasErrors('category_id');
    $this->actingAs($u)->post('/bills', $base + ['category_id' => makeCategory($u)->id, 'account_id' => makeAccount($other)->id])->assertSessionHasErrors('account_id');
    expect(Bill::count())->toBe(0);
});

it('pays a personal bill: expense transaction, payment row, next due advanced', function () {
    $u = User::factory()->create();
    $acc = makeAccount($u, 1000000);
    $bill = makeBill($u, ['next_due_on' => '2027-01-31']);

    $this->actingAs($u)->post("/bills/{$bill->id}/pay", ['amount' => '14,000', 'date' => '2027-01-30', 'account_id' => $acc->id])->assertRedirect();

    $t = Transaction::first();
    expect($t->type->value)->toBe('expense')->and($t->scope->value)->toBe('personal')->and($t->amount)->toBe(1400000)
        ->and($t->category_id)->toBe($bill->category_id)->and($t->description)->toBe('Rent')->and($t->account_id)->toBe($acc->id);
    $payment = $bill->payments()->first();
    expect($payment->transaction_id)->toBe($t->id)->and($payment->due_on->toDateString())->toBe('2027-01-31')->and($payment->paid_by)->toBe($u->id)
        ->and($bill->fresh()->next_due_on->toDateString())->toBe('2027-02-28')->and($bill->fresh()->active)->toBeTrue();
});

it('lets a family member pay a family bill with their own account in household scope', function () {
    [$h, $a, $b] = makeFamily();
    $bill = makeBill($h);
    $mine = makeAccount($b);

    $this->actingAs($b)->post("/bills/{$bill->id}/pay", ['amount' => '15000', 'date' => '2027-01-31', 'account_id' => $mine->id])->assertRedirect();

    $t = Transaction::first();
    expect($t->scope->value)->toBe('family')->and($t->household_id)->toBe($h->id)->and($t->account_id)->toBe($mine->id)->and($t->created_by)->toBe($b->id)
        ->and($bill->payments()->first()->paid_by)->toBe($b->id);
});

it('refuses to pay with another users account', function () {
    [$h, $a, $b] = makeFamily();
    $bill = makeBill($h);

    $this->actingAs($b)->post("/bills/{$bill->id}/pay", ['amount' => '15000', 'date' => '2027-01-31', 'account_id' => makeAccount($a)->id])->assertSessionHasErrors('account_id');
    expect(Transaction::count())->toBe(0)->and($bill->payments()->count())->toBe(0)->and($bill->fresh()->next_due_on->toDateString())->toBe('2027-01-31');
});

it('deactivates a one-off bill and a bill past its end date when paid', function () {
    $u = User::factory()->create();
    $once = makeBill($u, ['frequency' => 'once']);
    $emi = makeBill($u, ['next_due_on' => '2027-02-28', 'end_date' => '2027-02-28']);
    $ongoing = makeBill($u, ['next_due_on' => '2027-01-31', 'end_date' => '2027-02-28']);

    foreach ([$once, $emi, $ongoing] as $bill) {
        $this->actingAs($u)->post("/bills/{$bill->id}/pay", ['amount' => '10', 'date' => '2027-01-31'])->assertRedirect();
    }

    expect($once->fresh()->active)->toBeFalse()->and($emi->fresh()->active)->toBeFalse()
        ->and($ongoing->fresh()->active)->toBeTrue()->and($ongoing->fresh()->next_due_on->toDateString())->toBe('2027-02-28');
    $this->actingAs($u)->post("/bills/{$once->id}/pay", ['amount' => '10', 'date' => '2027-01-31'])->assertSessionHasErrors('bill');
});

it('keeps the bill when its payment transaction is deleted', function () {
    $u = User::factory()->create();
    $bill = makeBill($u);
    $this->actingAs($u)->post("/bills/{$bill->id}/pay", ['amount' => '10', 'date' => '2027-01-31']);

    Transaction::first()->delete();

    expect($bill->fresh())->not->toBeNull()->and($bill->payments()->first()->transaction_id)->toBeNull();
});

it('totals unpaid bills due this month, overdue included, for the dashboard', function () {
    $u = User::factory()->create();
    $this->travelTo(Carbon::parse('2027-03-10'));
    makeBill($u, ['amount' => 10000, 'next_due_on' => '2027-02-25']); // overdue
    makeBill($u, ['amount' => 20000, 'next_due_on' => '2027-03-31']);
    makeBill($u, ['amount' => 40000, 'next_due_on' => '2027-04-01']); // next month
    makeBill($u, ['amount' => 80000, 'next_due_on' => '2027-03-12', 'active' => false]);
    makeBill(User::factory()->create(), ['amount' => 160000, 'next_due_on' => '2027-03-12']);

    $this->actingAs($u)->get('/dashboard')->assertOk()->assertViewHas('billsDue', ['count' => 2, 'total' => 30000, 'overdue' => true])
        ->assertViewHas('upcomingBills', fn ($b) => $b->count() === 3);
});

it('shows no overdue flag when nothing is overdue', function () {
    $u = User::factory()->create();
    $this->travelTo(Carbon::parse('2027-03-10'));
    makeBill($u, ['next_due_on' => '2027-03-12']);

    $this->actingAs($u)->get('/dashboard')->assertViewHas('billsDue', ['count' => 1, 'total' => 1500000, 'overdue' => false]);
});

it('lets any member manage family bills and keeps outsiders and other users out', function () {
    [$h, $a, $b] = makeFamily();
    $outsider = User::factory()->create();
    $family = makeBill($h);
    $personal = makeBill($a);

    $this->actingAs($b)->get("/bills/{$family->id}/edit")->assertOk();
    $this->actingAs($b)->put("/bills/{$family->id}", ['scope' => 'family', 'name' => 'Rent 2', 'amount' => '10', 'category_id' => $family->category_id, 'frequency' => 'monthly', 'start_date' => '2027-01-31'])->assertRedirect();
    expect($family->fresh()->name)->toBe('Rent 2');

    foreach ([$family, $personal] as $bill) {
        $this->actingAs($outsider)->get("/bills/{$bill->id}/edit")->assertForbidden();
        $this->actingAs($outsider)->delete("/bills/{$bill->id}")->assertForbidden();
        $this->actingAs($outsider)->post("/bills/{$bill->id}/pay", ['amount' => '10', 'date' => '2027-01-31'])->assertForbidden();
    }
    $this->actingAs($b)->get("/bills/{$personal->id}/edit")->assertForbidden();

    $this->actingAs($outsider)->get('/bills?scope=family')->assertRedirect('/family');
    $this->actingAs($b)->delete("/bills/{$family->id}")->assertRedirect();
    expect(Bill::find($family->id))->toBeNull();
});

it('renders the bills page grouped', function () {
    $u = User::factory()->create();
    makeBill($u, ['name' => 'Late one', 'next_due_on' => now()->subDay()->toDateString()]);
    $this->actingAs($u)->get('/bills')->assertOk()->assertSee('Overdue')->assertSee('Late one');
});
