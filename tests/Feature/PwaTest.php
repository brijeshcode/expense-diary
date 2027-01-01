<?php

use App\Models\User;

it('serves a valid manifest with existing icons', function () {
    $m = json_decode(file_get_contents(public_path('manifest.webmanifest')), true);

    expect($m)->toHaveKeys(['name', 'short_name', 'start_url', 'scope', 'display', 'theme_color', 'background_color', 'icons'])
        ->and($m['display'])->toBe('standalone')->and($m['start_url'])->toBe('/dashboard');
    expect(collect($m['icons'])->pluck('purpose')->filter()->all())->toContain('maskable');
    foreach ($m['icons'] as $icon) {
        expect(public_path(ltrim($icon['src'], '/')))->toBeFile();
    }
    expect(public_path('icons/apple-touch-icon.png'))->toBeFile()->and(public_path('offline.html'))->toBeFile();
});

it('ships a service worker that only caches static assets', function () {
    $sw = file_get_contents(public_path('sw.js'));
    expect($sw)->toContain('offline.html')->toContain("startsWith('/build/')")->not->toContain('/dashboard');
});

it('links the manifest from the app and guest layouts', function () {
    $this->actingAs(User::factory()->create())->get('/accounts')->assertSee('rel="manifest"', false)->assertSee('apple-touch-icon', false);
});

it('links the manifest from the guest layout', function () {
    $this->get('/login')->assertSee('rel="manifest"', false);
});
