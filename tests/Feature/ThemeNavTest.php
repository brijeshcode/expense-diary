<?php

use App\Models\Household;
use App\Models\User;

function owner(): User
{
    $owner = User::factory()->create();
    $household = Household::factory()->create(['created_by' => $owner->id]);
    $household->users()->attach($owner, ['role' => 'owner', 'joined_at' => now()]);

    return $owner;
}

it('defaults the summary to personal and hides the scope toggle without a household', function () {
    $this->actingAs(User::factory()->create())->get('/summary')->assertOk()
        ->assertDontSee('id="scope-toggle"', false)->assertDontSee('Summary · Family', false);
});

it('shows the scope toggle to household members and honours family scope', function () {
    $u = owner();

    $this->actingAs($u)->get('/summary')->assertOk()->assertSee('id="scope-toggle"', false)->assertDontSee('Summary · Family', false);
    $this->actingAs($u)->get('/summary?scope=family')->assertOk()->assertSee('Summary · Family', false);
});

it('redirects family scope to the household page for non-members', function () {
    $this->actingAs(User::factory()->create())->get('/summary?scope=family')->assertRedirect(route('household.index'));
});

it('keeps four main nav links and puts the rest in the user menu', function () {
    $html = $this->actingAs(User::factory()->create())->get('/summary')->getContent();
    preg_match('/<div class="hidden space-x-8.*?<\/div>/s', $html, $m);

    expect(substr_count($m[0], '<a '))->toBe(4)
        ->and($m[0])->not->toContain(route('bills.index'))
        ->and($html)->toContain('>Money</div>', '>App</div>', route('accounts.index'), route('bills.index'), route('goals.index'), route('budgets.index'), route('import.create'));
});

it('inlines the theme script in the head and offers a theme setting', function () {
    $u = User::factory()->create();

    $this->actingAs($u)->get('/summary')->assertSee("localStorage.getItem('theme')", false);
    $this->actingAs($u)->get('/settings')->assertOk()->assertSee('id="theme"', false);
});
