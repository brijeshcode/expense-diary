<?php

use App\Models\User;

it('shows the welcome page to guests with both calls to action', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Family and personal money, kept apart.')
        ->assertSee(route('register'), false)
        ->assertSee(route('login'), false)
        ->assertSee('Create your account');
});

it('redirects signed-in users to the dashboard', function () {
    $this->actingAs(User::factory()->create())->get('/')->assertRedirect(route('dashboard'));
});

it('ships reduced-motion rules in the built stylesheet', function () {
    $css = collect(glob(public_path('build/assets/*.css')))->map(fn ($f) => file_get_contents($f))->implode('');

    expect($css)->toContain('prefers-reduced-motion');
});

it('renders the split auth layout with a password toggle', function () {
    $this->get('/login')->assertOk()->assertSee('Show password')->assertSee('Remember me');
    $this->get('/register')->assertOk()->assertSee('Create your account');
});
