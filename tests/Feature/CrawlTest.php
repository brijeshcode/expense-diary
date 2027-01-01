<?php

// Logs in a user with sample data and follows every same-origin GET link (depth 2); nothing may 404/500.
it('has no broken internal links', function () {
    $w = sampleWorld();
    $this->actingAs($w['a']);

    $seen = [];
    $queue = array_map(fn ($p) => [$p, 0], ['/dashboard', '/family/dashboard', '/summary', '/categories', '/settings', '/transactions', '/family/transactions',
        '/budgets', '/bills', '/goals', '/accounts', '/import', '/family', '/profile', '/spend-areas']);
    $skip = '#^/(logout|transactions/export|settings/export|import/skipped|pin)#';

    while ($queue) {
        [$path, $depth] = array_shift($queue);
        if (isset($seen[$path])) {
            continue;
        }
        $seen[$path] = true;
        $res = $this->get($path);
        expect($res->status())->toBeLessThan(400, "$path returned {$res->status()}");
        if ($res->isRedirect() || $depth >= 2 || ! str_contains((string) $res->headers->get('Content-Type'), 'html')) {
            continue;
        }
        preg_match_all('/<a\s[^>]*href="([^"#]+)"/i', $res->getContent(), $m);
        foreach ($m[1] as $href) {
            $p = parse_url(html_entity_decode($href));
            if (isset($p['host']) && $p['host'] !== 'localhost') {
                continue;
            }
            $target = ($p['path'] ?? '/').(isset($p['query']) ? '?'.$p['query'] : '');
            if (! str_starts_with($target, '/') || preg_match($skip, $target)) {
                continue;
            }
            $queue[] = [$target, $depth + 1];
        }
    }

    expect(count($seen))->toBeGreaterThan(30);
});
