<?php

use App\Actions\Category\SeedDefaultCategories;
use App\Models\Category;
use App\Models\Household;
use App\Models\Transaction;
use App\Models\User;

it('seeds default personal categories on registration', function () {
    $this->post('/register', ['name' => 'T', 'email' => 't@example.com', 'password' => 'password123', 'password_confirmation' => 'password123']);

    $user = User::firstWhere('email', 't@example.com');
    expect(Category::where('user_id', $user->id)->where('type', 'expense')->count())->toBe(85)
        ->and(Category::where('user_id', $user->id)->where('type', 'income')->count())->toBe(6)
        ->and(Category::where('user_id', $user->id)->where('name', 'Grocery')->exists())->toBeTrue();
});

it('seeds default family categories on household creation', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->post('/family', ['name' => 'Fam']);

    $household = $user->household();
    expect(Category::where('household_id', $household->id)->count())->toBe(91)
        ->and(Category::where('household_id', $household->id)->whereNotNull('user_id')->exists())->toBeFalse();
});

it('only uses icons and colours from the fixed lists', function () {
    foreach (array_merge(SeedDefaultCategories::EXPENSE, SeedDefaultCategories::INCOME) as [, $icon]) {
        expect(config('money.icons'))->toContain($icon);
    }
    foreach (SeedDefaultCategories::INCOME as [, , $color]) {
        expect(config('money.colors'))->toContain($color);
    }
});

it('gives personal and family defaults the same name to colour map', function () {
    $user = User::factory()->create();
    $household = Household::factory()->create();
    (new SeedDefaultCategories)->handle($user);
    (new SeedDefaultCategories)->handle($household);

    $map = fn ($rows) => $rows->mapWithKeys(fn ($c) => [$c->name => $c->color])->sortKeys()->all();
    $personal = $map(Category::where('user_id', $user->id)->where('type', 'expense')->get());
    $family = $map(Category::where('household_id', $household->id)->where('type', 'expense')->get());

    expect($personal)->toHaveCount(85)->toBe($family);
});

it('seeds the same colours regardless of palette size', function () {
    $user = User::factory()->create();
    config(['money.colors' => array_slice(config('money.colors'), 0, 5)]);
    (new SeedDefaultCategories)->handle($user);

    $seeded = Category::where('user_id', $user->id)->where('type', 'expense')->orderBy('id')->pluck('color')->all();
    expect($seeded)->toBe(array_column(SeedDefaultCategories::EXPENSE, 2));
});

it('renders every default and curated icon', function () {
    foreach (array_unique([...config('money.icons'), ...array_column(SeedDefaultCategories::EXPENSE, 1)]) as $icon) {
        expect(svg('lucide-'.$icon)->toHtml())->toContain('<svg');
    }
});

it('seeds the quick expense set and income as quick', function () {
    $user = User::factory()->create();
    (new SeedDefaultCategories)->handle($user);

    expect(Category::where('user_id', $user->id)->where('type', 'expense')->where('is_quick', true)->pluck('name')->sort()->values()->all())
        ->toBe(collect(SeedDefaultCategories::QUICK)->sort()->values()->all())
        ->and(Category::where('user_id', $user->id)->where('type', 'income')->where('is_quick', false)->exists())->toBeFalse();
});

it('makes new categories quick by default and toggles quick', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->post('/categories', ['name' => 'X', 'type' => 'expense', 'icon' => 'tag', 'color' => '#ef4444']);
    $cat = Category::firstWhere('name', 'X');
    expect($cat->is_quick)->toBeTrue();

    $this->actingAs($user)->patch(route('categories.quick', $cat))->assertRedirect();
    expect($cat->fresh()->is_quick)->toBeFalse();

    $this->actingAs(User::factory()->create())->patch(route('categories.quick', $cat))->assertForbidden();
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

it('renders every grouped icon and keeps the palette large', function () {
    foreach (config('money.icon_groups') as $names) {
        foreach ($names as $icon) {
            expect(svg('lucide-'.$icon)->toHtml())->toContain('<svg');
        }
    }
    expect(config('money.colors'))->toHaveCount(36)->and(config('money.icons'))->toContain('utensils', 'circle');
});
