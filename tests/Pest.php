<?php

use App\Models\Account;
use App\Models\Category;
use App\Models\Household;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/*
| Money test helpers (accounts, categories, family).
*/

function makeAccount(User $user, int $opening = 0): Account
{
    return Account::factory()->create(['user_id' => $user->id, 'opening_balance' => $opening]);
}

function makeCategory(User|Household $owner, string $type = 'expense'): Category
{
    return Category::factory()->create([
        'user_id' => $owner instanceof User ? $owner->id : null,
        'household_id' => $owner instanceof Household ? $owner->id : null,
        'type' => $type,
    ]);
}

function makeFamily(int $members = 2): array
{
    $household = Household::factory()->create();
    $users = User::factory()->count($members)->create();
    foreach ($users as $i => $user) {
        $household->users()->attach($user, ['role' => $i === 0 ? 'owner' : 'member', 'joined_at' => now()]);
    }

    return [$household, ...$users];
}

function txnData(array $overrides = []): array
{
    return array_merge(['type' => 'expense', 'scope' => 'personal', 'amount' => '100.00', 'date' => now()->toDateString(), 'note' => null], $overrides);
}

function makeTxn(array $o): Transaction
{
    return Transaction::create($o + ['type' => 'expense', 'scope' => 'personal', 'amount' => 10000, 'date' => now()->toDateString()]);
}
