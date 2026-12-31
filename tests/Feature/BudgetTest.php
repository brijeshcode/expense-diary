<?php

use App\Models\CategoryBudget;
use App\Models\User;

it('sets and clears the personal budget', function () {
    $u = User::factory()->create();

    $this->actingAs($u)->put('/budgets', ['scope' => 'personal', 'amount' => '25,000.50'])->assertRedirect();
    expect($u->fresh()->monthly_budget)->toBe(2500050);

    $this->actingAs($u)->put('/budgets', ['scope' => 'personal', 'amount' => ''])->assertRedirect();
    expect($u->fresh()->monthly_budget)->toBeNull();
});

it('rejects invalid budget amounts', function (string $amount) {
    $u = User::factory()->create();
    $this->actingAs($u)->put('/budgets', ['scope' => 'personal', 'amount' => $amount])->assertSessionHasErrors('amount');
})->with(['0', '-1', 'abc', '1.234']);

it('lets any member set the family budget without touching personal budgets', function () {
    [$h, $a, $b] = makeFamily();

    $this->actingAs($b)->put('/budgets', ['scope' => 'family', 'amount' => '5000'])->assertRedirect();
    expect($h->fresh()->monthly_budget)->toBe(500000)->and($b->fresh()->monthly_budget)->toBeNull();
});

it('refuses a family budget without a household', function () {
    $u = User::factory()->create();
    $this->actingAs($u)->put('/budgets', ['scope' => 'family', 'amount' => '5000'])->assertSessionHasErrors('scope');
    $this->actingAs($u)->get('/budgets?scope=family')->assertRedirect('/family');
});

it('saves, updates and clears a category budget', function () {
    $u = User::factory()->create();
    $cat = makeCategory($u);

    $this->actingAs($u)->put('/budgets/category', ['scope' => 'personal', 'category_id' => $cat->id, 'amount' => '100'])->assertRedirect();
    $this->actingAs($u)->put('/budgets/category', ['scope' => 'personal', 'category_id' => $cat->id, 'amount' => '250'])->assertRedirect();
    expect(CategoryBudget::count())->toBe(1)->and(CategoryBudget::first()->amount)->toBe(25000);

    $this->actingAs($u)->put('/budgets/category', ['scope' => 'personal', 'category_id' => $cat->id, 'amount' => ''])->assertRedirect();
    expect(CategoryBudget::count())->toBe(0);
});

it('rejects category budgets for categories outside the scope', function () {
    [$h, $a] = makeFamily(1);
    $other = makeCategory(User::factory()->create());
    $income = makeCategory($a, 'income');
    $family = makeCategory($h);
    $mine = makeCategory($a);

    foreach ([[$other, 'personal'], [$income, 'personal'], [$family, 'personal'], [$mine, 'family']] as [$cat, $scope]) {
        $this->actingAs($a)->put('/budgets/category', ['scope' => $scope, 'category_id' => $cat->id, 'amount' => '100'])->assertSessionHasErrors('category_id');
    }
    $this->actingAs($a)->put('/budgets/category', ['scope' => 'family', 'category_id' => $family->id, 'amount' => '100'])->assertSessionHasNoErrors();
    expect(CategoryBudget::count())->toBe(1);
});

it('shows only the scope categories on the budgets page', function () {
    [$h, $a] = makeFamily(1);
    $mine = makeCategory($a);
    $mine->update(['name' => 'Zmine']);
    $fam = makeCategory($h);
    $fam->update(['name' => 'Zfamily']);
    $stranger = makeCategory(User::factory()->create());
    $stranger->update(['name' => 'Zstranger']);

    $this->actingAs($a)->get('/budgets')->assertOk()->assertSee($mine->name)->assertDontSee($fam->name)->assertDontSee($stranger->name);
    $this->actingAs($a)->get('/budgets?scope=family')->assertOk()->assertSee($fam->name);
});
