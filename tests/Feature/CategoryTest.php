<?php

use App\Actions\Category\SeedDefaultCategories;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;

it('seeds default personal categories on registration', function () {
    $this->post('/register', ['name' => 'T', 'email' => 't@example.com', 'password' => 'password123', 'password_confirmation' => 'password123']);

    $user = User::firstWhere('email', 't@example.com');
    expect(Category::where('user_id', $user->id)->where('type', 'expense')->count())->toBe(15)
        ->and(Category::where('user_id', $user->id)->where('type', 'income')->count())->toBe(6)
        ->and(Category::where('user_id', $user->id)->where('name', 'Groceries')->exists())->toBeTrue();
});

it('seeds default family categories on household creation', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->post('/family', ['name' => 'Fam']);

    $household = $user->household();
    expect(Category::where('household_id', $household->id)->count())->toBe(21)
        ->and(Category::where('household_id', $household->id)->whereNotNull('user_id')->exists())->toBeFalse();
});

it('only uses icons and colours from the fixed lists', function () {
    foreach ((new ReflectionClass(SeedDefaultCategories::class))->getConstants() as $rows) {
        foreach ($rows as [, $icon, $color]) {
            expect(config('money.icons'))->toContain($icon)->and(config('money.colors'))->toContain($color);
        }
    }
});

it('renders every curated icon', function () {
    foreach (config('money.icons') as $icon) {
        expect(svg('lucide-'.$icon)->toHtml())->toContain('<svg');
    }
});

it('creates a personal category and rejects bad icon or colour', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/categories', ['name' => 'Pets', 'type' => 'expense', 'icon' => 'paw-print', 'color' => '#ef4444', 'scope' => 'personal'])->assertRedirect();
    expect(Category::firstWhere('name', 'Pets')->user_id)->toBe($user->id);

    $this->actingAs($user)->post('/categories', ['name' => 'X', 'type' => 'expense', 'icon' => 'nope', 'color' => '#123456'])
        ->assertSessionHasErrors(['icon', 'color']);
});

it('lets any household member add and edit family categories but not outsiders', function () {
    [$household, $a, $b] = makeFamily();
    $outsider = User::factory()->create();

    $this->actingAs($b)->post('/categories', ['name' => 'Pets', 'type' => 'expense', 'icon' => 'paw-print', 'color' => '#ef4444', 'scope' => 'family'])->assertRedirect();
    $cat = Category::firstWhere('name', 'Pets');
    expect($cat->household_id)->toBe($household->id)->and($cat->user_id)->toBeNull();

    $update = ['name' => 'Pet care', 'type' => 'expense', 'icon' => 'paw-print', 'color' => '#ef4444'];
    $this->actingAs($a)->put("/categories/{$cat->id}", $update)->assertRedirect();
    expect($cat->fresh()->name)->toBe('Pet care');
    $this->actingAs($outsider)->put("/categories/{$cat->id}", $update)->assertForbidden();
    $this->actingAs($outsider)->post('/categories', $update + ['scope' => 'family'])->assertSessionHasErrors('scope');
});

it('does not let others touch a personal category', function () {
    $owner = User::factory()->create();
    $cat = makeCategory($owner);

    $this->actingAs(User::factory()->create())->delete("/categories/{$cat->id}")->assertForbidden();
});

it('blocks deleting a category that is in use but deletes an unused one', function () {
    $user = User::factory()->create();
    $acc = makeAccount($user);
    $used = makeCategory($user);
    $unused = makeCategory($user);
    Transaction::create(txnData(['account_id' => $acc->id, 'category_id' => $used->id, 'created_by' => $user->id, 'amount' => 100]));

    $this->actingAs($user)->delete("/categories/{$used->id}")->assertSessionHasErrors('category');
    expect(Category::find($used->id))->not->toBeNull();

    $this->actingAs($user)->delete("/categories/{$unused->id}")->assertRedirect();
    expect(Category::find($unused->id))->toBeNull();
});
