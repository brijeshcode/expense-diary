<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

function visits(): int
{
    return (int) DB::table('site_stats')->where('key', 'visits')->value('value');
}

it('shows the welcome page to guests with both calls to action', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Personal finance app for families in India')
        ->assertSee(route('register'), false)
        ->assertSee(route('login'), false)
        ->assertSee('Create your account');
});

it('redirects signed-in users to the dashboard without counting a visit', function () {
    $this->actingAs(User::factory()->create())->get('/')->assertRedirect(route('dashboard'));

    expect(visits())->toBe(0);
});

it('counts every guest page view and shows the total with Indian grouping', function () {
    DB::table('site_stats')->insert(['key' => 'visits', 'value' => 1233566]);

    $this->get('/')->assertOk()->assertSee('12,33,567 visits');
    $this->get('/');

    expect(visits())->toBe(1233568);
});

it('does not count bots or previews but still shows the total', function () {
    DB::table('site_stats')->insert(['key' => 'visits', 'value' => 41]);

    foreach (['Googlebot/2.1', 'Mozilla/5.0 (compatible; bingbot)', 'Slackbot-LinkExpanding', 'HeadlessChrome/120', 'WhatsApp link preview', 'Yahoo! Slurp', 'SomeCrawler/1.0', 'spider-x'] as $agent) {
        $this->withHeader('User-Agent', $agent)->get('/')->assertOk()->assertSee('41 visits');
    }

    expect(visits())->toBe(41);
});

it('starts the counter at one on the first visit', function () {
    $this->withHeader('User-Agent', 'Mozilla/5.0 Firefox/120')->get('/')->assertSee('1 visit');

    expect(visits())->toBe(1);
});

it('links the developer credit only when a LinkedIn address is set', function () {
    config(['app.developer_linkedin' => null]);
    $this->get('/')->assertSee('Built by Brijesh Chaturvedi')->assertDontSee('linkedin.com');

    config(['app.developer_linkedin' => 'https://www.linkedin.com/in/example']);
    $this->get('/')->assertSee('href="https://www.linkedin.com/in/example"', false)->assertSee('rel="noopener"', false);
});

it('ships reduced-motion rules in the built stylesheet', function () {
    $css = collect(glob(public_path('build/assets/*.css')))->map(fn ($f) => file_get_contents($f))->implode('');

    expect($css)->toContain('prefers-reduced-motion');
});

it('renders the split auth layout with a password toggle', function () {
    $this->get('/login')->assertOk()->assertSee('Show password')->assertSee('Remember me');
    $this->get('/register')->assertOk()->assertSee('Create your account');
});
