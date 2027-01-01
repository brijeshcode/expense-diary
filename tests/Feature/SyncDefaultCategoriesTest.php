<?php

use App\Models\Bill;
use App\Models\Category;
use App\Models\Household;
use App\Models\User;

function cat($owner, string $name, string $icon = 'flame', string $color = '#ef4444'): Category
{
    return Category::create([
        $owner instanceof User ? 'user_id' : 'household_id' => $owner->id,
        'name' => $name, 'type' => 'expense', 'icon' => $icon, 'color' => $color,
    ]);
}

it('renames Gas to Gas Cylinder with the default icon and colour', function () {
    $user = User::factory()->create();
    $gas = cat($user, 'Gas');

    $this->artisan('categories:sync-defaults')->assertSuccessful();

    expect($gas->fresh())->name->toBe('Gas Cylinder')->icon->toBe('lpg-cylinder')->color->toBe('#e2e02a');
});

it('merges Gas into an existing Gas Cylinder', function () {
    $user = User::factory()->create();
    $gas = cat($user, 'Gas');
    $target = cat($user, 'Gas Cylinder');
    $acc = makeAccount($user);
    $txn = makeTxn(['account_id' => $acc->id, 'category_id' => $gas->id, 'created_by' => $user->id, 'description' => 'x']);
    $bill = Bill::create(['user_id' => $user->id, 'name' => 'Gas', 'amount' => 100, 'category_id' => $gas->id, 'frequency' => 'monthly', 'due_day' => 1, 'start_date' => now(), 'next_due_on' => now()]);

    $this->artisan('categories:sync-defaults')->assertSuccessful();

    expect(Category::find($gas->id))->toBeNull()
        ->and($txn->fresh()->category_id)->toBe($target->id)
        ->and($bill->fresh()->category_id)->toBe($target->id);
});

it('moves cylinder-like spends within the right scope and is idempotent', function () {
    $user = User::factory()->create();
    $household = Household::factory()->create();
    $household->users()->attach($user, ['role' => 'owner', 'joined_at' => now()]);
    $other = cat($user, 'Grocery');
    $familyOther = cat($household, 'Grocery');
    $acc = makeAccount($user);
    $mk = fn ($desc, $scope, $cat, $note = null) => makeTxn(['account_id' => $acc->id, 'category_id' => $cat->id, 'created_by' => $user->id,
        'scope' => $scope, 'household_id' => $scope === 'family' ? $household->id : null, 'description' => $desc, 'note' => $note]);

    $hits = collect(['LPG refill', 'gas cylender', 'Cilinder', 'silender', 'Indane', 'HP Gas bill'])->map(fn ($d) => $mk($d, 'personal', $other));
    $noteHit = $mk('misc', 'personal', $other, 'Bharat Gas');
    $miss = $mk('Rice', 'personal', $other);
    $family = $mk('cylinder', 'family', $familyOther);

    $this->artisan('categories:sync-defaults')->assertSuccessful()->expectsOutputToContain('Transactions moved to Gas Cylinder: 8');

    $personalGas = Category::where('user_id', $user->id)->where('name', 'Gas Cylinder')->first();
    $familyGas = Category::where('household_id', $household->id)->where('name', 'Gas Cylinder')->first();
    expect($hits->every(fn ($t) => $t->fresh()->category_id === $personalGas->id))->toBeTrue()
        ->and($noteHit->fresh()->category_id)->toBe($personalGas->id)
        ->and($miss->fresh()->category_id)->toBe($other->id)
        ->and($family->fresh()->category_id)->toBe($familyGas->id);

    $this->artisan('categories:sync-defaults')->assertSuccessful()
        ->expectsOutputToContain('Transactions moved to Gas Cylinder: 0')->expectsOutputToContain('Colour/icon updated: 0');
});

it('overwrites colour and icon of default-named expense categories only', function () {
    $user = User::factory()->create();
    $a = cat($user, 'Grocery', 'tag', '#000000');
    $custom = cat($user, 'My thing', 'tag', '#000000');

    $this->artisan('categories:sync-defaults')->assertSuccessful();

    expect($a->fresh())->icon->toBe('shopping-cart')->color->toBe('#7cb342')
        ->and($custom->fresh()->color)->toBe('#000000');
});
