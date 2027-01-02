<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

function pinUser(int $timeout = 5): User
{
    return User::factory()->create(['pin_hash' => Hash::make('1234'), 'pin_timeout_minutes' => $timeout]);
}

function unlocked(User $user)
{
    return test()->actingAs($user)->withSession(['pin_last_activity' => now()->timestamp]);
}

it('enables a pin after confirmation', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->post('/settings/pin', ['pin' => '4321', 'pin_confirmation' => '4321', 'timeout' => 15])->assertSessionHasNoErrors();

    $user->refresh();
    expect(Hash::check('4321', $user->pin_hash))->toBeTrue()->and($user->pin_timeout_minutes)->toBe(15);
    expect(session('pin_last_activity'))->not->toBeNull();
});

it('rejects bad pins', function (string $pin, string $confirm) {
    $user = User::factory()->create();
    $this->actingAs($user)->post('/settings/pin', ['pin' => $pin, 'pin_confirmation' => $confirm, 'timeout' => 5])->assertSessionHasErrors('pin');
    expect($user->refresh()->pin_hash)->toBeNull();
})->with([['1234', '1235'], ['12a4', '12a4'], ['123', '123'], ['12345', '12345']]);

it('never redirects users without a pin', function () {
    $this->actingAs(User::factory()->create())->get('/accounts')->assertOk();
});

it('redirects a locked user to /pin and remembers the url', function () {
    $this->actingAs(pinUser())->get('/accounts')->assertRedirect('/pin');
    expect(session('url.intended'))->toContain('/accounts');
});

it('lets an unlocked user through and the pin routes do not loop', function () {
    $user = pinUser();
    unlocked($user)->get('/accounts')->assertOk();
    $this->actingAs($user)->get('/pin')->assertOk();
});

it('unlocks with the correct pin and goes to the intended url', function () {
    $user = pinUser();
    $this->actingAs($user)->withSession(['url.intended' => url('/accounts')])
        ->post('/pin', ['pin' => '1234'])->assertRedirect(url('/accounts'));
    $this->get('/accounts')->assertOk();
});

it('wrong pin errors and counts attempts', function () {
    $user = pinUser();
    $this->actingAs($user)->post('/pin', ['pin' => '0000'])->assertSessionHasErrors('pin');
    $this->get('/accounts')->assertRedirect('/pin');
});

it('logs out after 5 wrong attempts', function () {
    $user = pinUser();
    $this->actingAs($user);
    foreach (range(1, 4) as $i) {
        $this->post('/pin', ['pin' => '0000'])->assertRedirect(route('pin.show'))->assertSessionHasErrors('pin');
    }
    $this->post('/pin', ['pin' => '0000'])->assertRedirect(route('login'))->assertSessionHas('status', 'Too many attempts. Log in with your password.');
    $this->assertGuest();
});

it('relocks after the timeout', function () {
    $user = pinUser(5);
    unlocked($user)->get('/accounts')->assertOk();
    $this->travel(4)->minutes();
    $this->get('/accounts')->assertOk();
    $this->travel(6)->minutes();
    $this->get('/accounts')->assertRedirect('/pin');
});

it('activity keeps the session unlocked', function () {
    $user = pinUser(5);
    unlocked($user)->get('/accounts')->assertOk();
    foreach (range(1, 3) as $i) {
        $this->travel(4)->minutes();
        $this->get('/accounts')->assertOk();
    }
});

it('fresh password login counts as unlocked', function () {
    $user = pinUser();
    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect();
    $this->get('/accounts')->assertOk();
});

it('forgot pin logs out with a message', function () {
    $this->actingAs(pinUser())->post('/pin/forgot')->assertRedirect(route('login'))->assertSessionHas('status');
    $this->assertGuest();
});

it('changing the pin needs the current pin', function () {
    $user = pinUser();
    $data = ['pin' => '9999', 'pin_confirmation' => '9999', 'timeout' => 5];
    unlocked($user)->put('/settings/pin', $data + ['current_pin' => '0000'])->assertSessionHasErrors('current_pin');
    expect(Hash::check('1234', $user->refresh()->pin_hash))->toBeTrue();
    $this->put('/settings/pin', $data + ['current_pin' => '1234'])->assertSessionHasNoErrors();
    expect(Hash::check('9999', $user->refresh()->pin_hash))->toBeTrue();
});

it('disabling needs the current pin or the password', function () {
    $user = pinUser();
    unlocked($user)->delete('/settings/pin', ['current' => 'nope'])->assertSessionHasErrors('current');
    expect($user->refresh()->pin_hash)->not->toBeNull();
    $this->delete('/settings/pin', ['current' => '1234'])->assertSessionHasNoErrors();
    expect($user->refresh()->pin_hash)->toBeNull();

    $user2 = pinUser();
    unlocked($user2)->delete('/settings/pin', ['current' => 'password'])->assertSessionHasNoErrors();
    expect($user2->refresh()->pin_hash)->toBeNull();
});

it('saves the timeout without touching the pin', function () {
    $user = pinUser();
    unlocked($user)->patch('/settings/pin/timeout', ['timeout' => 30])->assertSessionHasNoErrors();
    expect($user->refresh()->pin_timeout_minutes)->toBe(30);
    unlocked($user)->patch('/settings/pin/timeout', ['timeout' => 7])->assertSessionHasErrors('timeout');
});

it('settings page is behind the lock and never leaks the hash', function () {
    $user = pinUser();
    $this->actingAs($user)->get('/settings')->assertRedirect('/pin');
    unlocked($user)->get('/settings')->assertOk()->assertDontSee($user->pin_hash);
    expect($user->toArray())->not->toHaveKey('pin_hash');
});

it('shows remaining attempts after a wrong pin', function () {
    $this->actingAs(pinUser());
    $this->post('/pin', ['pin' => '0000']);
    $this->get('/pin')->assertSee('Wrong PIN. 4 tries left.');
    foreach (range(1, 3) as $i) {
        $this->post('/pin', ['pin' => '0000']);
    }
    $this->get('/pin')->assertSee('Wrong PIN. 1 try left.');
});

it('pin screen has the live region, keys and greeting', function () {
    $user = pinUser();
    $this->actingAs($user)->get('/pin')->assertOk()
        ->assertSee('aria-live="polite"', false)
        ->assertSee('aria-label="7"', false)
        ->assertSee('aria-label="Backspace"', false)
        ->assertSee('Welcome back, '.explode(' ', $user->name)[0]);
});

it('locks on demand so the next page asks for the pin', function () {
    $user = pinUser();
    unlocked($user)->post('/pin/lock')->assertRedirect(route('pin.show'));
    $this->get('/dashboard')->assertRedirect(route('pin.show'));
});

it('locks the session when the pin screen is opened or a wrong pin is entered', function () {
    $user = pinUser();
    unlocked($user)->get('/pin')->assertOk();
    $this->get('/dashboard')->assertRedirect(route('pin.show'));

    unlocked($user)->post('/pin', ['pin' => '0000']);
    $this->get('/dashboard')->assertRedirect(route('pin.show'));
});
