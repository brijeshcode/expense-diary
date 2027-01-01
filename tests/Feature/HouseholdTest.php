<?php

use App\Models\Household;
use App\Models\User;

function householdWithOwner(): array
{
    $owner = User::factory()->create();
    $household = Household::factory()->create(['created_by' => $owner->id]);
    $household->users()->attach($owner, ['role' => 'owner', 'joined_at' => now()]);

    return [$owner, $household];
}

function addMember(Household $household): User
{
    $user = User::factory()->create();
    $household->users()->attach($user, ['role' => 'member', 'joined_at' => now()]);

    return $user;
}

it('creates a household and makes the creator owner', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/family', ['name' => 'Chaturvedi'])->assertRedirect('/family');

    $household = Household::firstWhere('name', 'Chaturvedi');
    expect($household->invite_code)->toHaveLength(8)
        ->and($household->created_by)->toBe($user->id)
        ->and($user->fresh()->isOwnerOf($household))->toBeTrue();
});

it('requires a name to create a household', function () {
    $this->actingAs(User::factory()->create())->post('/family', ['name' => ''])->assertSessionHasErrors('name');
});

it('joins a household by invite code', function () {
    [, $household] = householdWithOwner();
    $user = User::factory()->create();

    $this->actingAs($user)->post('/family/join', ['invite_code' => $household->invite_code])->assertRedirect('/family');

    expect($household->users()->where('users.id', $user->id)->first()->pivot->role)->toBe('member');
});

it('rejects an invalid invite code', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/family/join', ['invite_code' => 'NOPE1234'])->assertSessionHasErrors('invite_code');

    expect($user->households()->count())->toBe(0);
});

it('cannot join or create a second household', function () {
    [$owner] = householdWithOwner();
    [, $other] = householdWithOwner();

    $this->actingAs($owner)->post('/family/join', ['invite_code' => $other->invite_code])->assertSessionHasErrors('invite_code');
    $this->actingAs($owner)->post('/family', ['name' => 'Second'])->assertSessionHasErrors('name');

    expect($owner->households()->count())->toBe(1);
});

it('shows the household page to members, invite code to owner only', function () {
    [$owner, $household] = householdWithOwner();
    $member = addMember($household);

    $this->actingAs($member)->get('/family')->assertOk()->assertSee($owner->name)->assertDontSee($household->invite_code);
    $this->actingAs($owner)->get('/family')->assertOk()->assertSee($household->invite_code);
});

it('forbids a non-member from viewing or acting on a household', function () {
    [, $household] = householdWithOwner();
    $outsider = User::factory()->create();

    $this->actingAs($outsider)->post("/family/{$household->id}/regenerate-code")->assertForbidden();
    $this->actingAs($outsider)->get("/family/{$household->id}")->assertForbidden();
});

it('lets only the owner regenerate the invite code', function () {
    [$owner, $household] = householdWithOwner();
    $member = addMember($household);
    $old = $household->invite_code;

    $this->actingAs($member)->post("/family/{$household->id}/regenerate-code")->assertForbidden();
    expect($household->fresh()->invite_code)->toBe($old);

    $this->actingAs($owner)->post("/family/{$household->id}/regenerate-code")->assertRedirect('/family');
    expect($household->fresh()->invite_code)->not->toBe($old)->toHaveLength(8);
});

it('lets only the owner remove a member', function () {
    [$owner, $household] = householdWithOwner();
    $member = addMember($household);
    $other = addMember($household);

    $this->actingAs($member)->delete("/family/{$household->id}/members/{$other->id}")->assertForbidden();
    expect($household->users()->count())->toBe(3);

    $this->actingAs($owner)->delete("/family/{$household->id}/members/{$member->id}")->assertRedirect('/family');
    expect($household->users()->count())->toBe(2);
});

it('does not let the owner remove themselves or a non-member', function () {
    [$owner, $household] = householdWithOwner();
    $stranger = User::factory()->create();

    $this->actingAs($owner)->delete("/family/{$household->id}/members/{$owner->id}")->assertForbidden();
    $this->actingAs($owner)->delete("/family/{$household->id}/members/{$stranger->id}")->assertForbidden();
});

it('lets a member leave', function () {
    [, $household] = householdWithOwner();
    $member = addMember($household);

    $this->actingAs($member)->post("/family/{$household->id}/leave")->assertRedirect('/family');

    expect($member->households()->count())->toBe(0);
});

it('blocks the owner from leaving', function () {
    [$owner, $household] = householdWithOwner();
    addMember($household);

    $this->actingAs($owner)->post("/family/{$household->id}/leave")->assertForbidden();
    expect($household->users()->count())->toBe(2);
});

it('lets a lone owner delete the household but not when others exist', function () {
    [$owner, $household] = householdWithOwner();
    $member = addMember($household);

    $this->actingAs($owner)->delete("/family/{$household->id}")->assertForbidden();

    $household->users()->detach($member);
    $this->actingAs($owner)->delete("/family/{$household->id}")->assertRedirect('/family');
    expect(Household::count())->toBe(0);
});

it('lets the owner rename the group and blocks others', function () {
    [$owner, $household] = householdWithOwner();
    $member = addMember($household);

    $this->actingAs($owner)->patch(route('household.update', $household), ['name' => 'New Name'])->assertRedirect()->assertSessionHas('status');
    expect($household->fresh()->name)->toBe('New Name');

    $this->actingAs($member)->patch(route('household.update', $household), ['name' => 'X'])->assertForbidden();
    $this->actingAs(User::factory()->create())->patch(route('household.update', $household), ['name' => 'X'])->assertForbidden();
    $this->actingAs($owner)->patch(route('household.update', $household), ['name' => ''])->assertSessionHasErrors('name');
    expect($household->fresh()->name)->toBe('New Name');
});

it('saves home scope and routes home accordingly', function () {
    [$owner] = householdWithOwner();
    $solo = User::factory()->create();

    $this->actingAs($owner)->patch('/settings/home', ['home_scope' => 'family'])->assertRedirect();
    expect($owner->fresh()->home_scope)->toBe('family');
    $this->actingAs($owner)->get('/')->assertRedirect(route('family.dashboard'));

    $this->actingAs($solo)->patch('/settings/home', ['home_scope' => 'family'])->assertSessionHasErrors('home_scope');
    $this->actingAs($solo)->get('/')->assertRedirect(route('dashboard'));

    $owner->forceFill(['password' => bcrypt('secret-pass')])->save();
    auth()->logout();
    $this->post('/login', ['email' => $owner->email, 'password' => 'secret-pass'])->assertRedirect(route('family.dashboard', absolute: false));
});
