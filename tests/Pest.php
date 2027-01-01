<?php

use App\Models\Account;
use App\Models\Bill;
use App\Models\Category;
use App\Models\CategoryBudget;
use App\Models\Goal;
use App\Models\GoalContribution;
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
    return Account::factory()->create(['user_id' => $user->id, 'opening_balance' => $opening, 'name' => 'Acct '.uniqid()]);
}

function makeCategory(User|Household $owner, string $type = 'expense'): Category
{
    return Category::factory()->create([
        'user_id' => $owner instanceof User ? $owner->id : null,
        'household_id' => $owner instanceof Household ? $owner->id : null,
        'type' => $type,
        'name' => 'Cat '.uniqid(),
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

// Launch audit helper: a family of two with categories, accounts, transactions, a bill, a goal and a budget.
function sampleWorld(): array
{
    [$household, $a, $b] = makeFamily();
    $cat = makeCategory($a);
    $inc = makeCategory($a, 'income');
    $fam = makeCategory($household);
    $acc = makeAccount($a, 500000);
    $acc2 = makeAccount($a);
    foreach (range(0, 11) as $i) {
        $date = now()->subMonths($i)->toDateString();
        makeTxn(['created_by' => $a->id, 'category_id' => $cat->id, 'account_id' => $acc->id, 'date' => $date, 'description' => "Shop $i"]);
        makeTxn(['created_by' => $a->id, 'category_id' => $inc->id, 'type' => 'income', 'account_id' => $acc->id, 'date' => $date]);
        makeTxn(['created_by' => $b->id, 'category_id' => $fam->id, 'scope' => 'family', 'household_id' => $household->id, 'date' => $date]);
    }
    makeTxn(['type' => 'transfer', 'created_by' => $a->id, 'account_id' => $acc->id, 'to_account_id' => $acc2->id]);
    $bill = Bill::create(['user_id' => $a->id, 'name' => 'Rent', 'amount' => 100000, 'category_id' => $cat->id, 'frequency' => 'monthly',
        'due_day' => 5, 'start_date' => now()->startOfMonth()->toDateString(), 'next_due_on' => now()->addDays(3)->toDateString()]);
    $goal = Goal::create(['user_id' => $a->id, 'name' => 'Trip', 'target_amount' => 500000, 'icon' => 'plane', 'color' => '#4f46e5']);
    GoalContribution::create(['goal_id' => $goal->id, 'amount' => 1000, 'date' => now()->toDateString(), 'added_by' => $a->id]);
    CategoryBudget::create(['category_id' => $cat->id, 'amount' => 200000]);
    $a->update(['monthly_budget' => 1000000]);

    return compact('household', 'a', 'b', 'cat', 'inc', 'fam', 'acc', 'acc2', 'bill', 'goal');
}
