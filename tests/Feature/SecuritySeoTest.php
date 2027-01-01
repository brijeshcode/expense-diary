<?php

use App\Models\User;

it('sends security headers on every response', function () {
    $res = $this->get('/login');
    $res->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy');
    expect($res->headers->get('Content-Security-Policy'))->toContain("frame-ancestors 'none'")->toContain("object-src 'none'");
    expect($res->headers->has('Strict-Transport-Security'))->toBeFalse();
    expect($res->headers->has('X-Robots-Tag'))->toBeFalse();
});

it('sends HSTS in production only', function () {
    $this->app['env'] = 'production';
    $this->get('/login')->assertHeader('Strict-Transport-Security');
});

it('marks authenticated pages noindex', function () {
    $res = $this->actingAs(User::factory()->create())->get('/dashboard');
    $res->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    expect($res->getContent())->toContain('<meta name="robots" content="noindex, nofollow">');
});

it('serves robots.txt and sitemap.xml', function () {
    $robots = $this->get('/robots.txt')->assertOk()->getContent();
    expect($robots)->toContain('Disallow: /')->toContain('Allow: /login')->toContain('Sitemap: '.url('/sitemap.xml'));

    $sitemap = $this->get('/sitemap.xml')->assertOk()->getContent();
    expect($sitemap)->toContain('<loc>'.url('/').'</loc>')->toContain('/login')->toContain('/register');
});

it('renders public seo tags from the shared partial', function () {
    $html = view('layouts.seo', ['title' => 'T', 'description' => 'D'])->render();
    expect($html)->toContain('name="description" content="D"')->toContain('rel="canonical"')->toContain('og:title')->toContain('twitter:card');
});

it('rate limits password reset requests', function () {
    foreach (range(1, 6) as $i) {
        $res = $this->post('/forgot-password', ['email' => 'nobody@example.com']);
    }
    $res->assertStatus(429);
});
