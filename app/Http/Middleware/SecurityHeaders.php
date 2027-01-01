<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Security headers on every web response. Authenticated pages also get noindex.
class SecurityHeaders
{
    // Alpine's standard build evaluates expressions with new Function(), so script-src needs 'unsafe-eval'.
    // Switching to @alpinejs/csp would remove it but forbids the inline expressions used across the views.
    // style-src 'unsafe-inline' is needed for Alpine :style bindings and inline style attributes.
    private const CSP = "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; "
        ."style-src 'self' 'unsafe-inline' https://fonts.bunny.net; font-src 'self' https://fonts.bunny.net data:; "
        ."img-src 'self' data:; connect-src 'self'; manifest-src 'self'; worker-src 'self'; "
        ."object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'";

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $headers = [
            'X-Frame-Options' => 'DENY',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=()',
        ];
        // The Vite dev server is another origin; skip CSP locally so HMR works.
        if (! app()->environment('local')) {
            $headers['Content-Security-Policy'] = self::CSP;
        }
        if (app()->isProduction()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }
        if ($request->user()) {
            $headers['X-Robots-Tag'] = 'noindex, nofollow';
        }
        foreach ($headers as $name => $value) {
            $response->headers->set($name, $value);
        }

        return $response;
    }
}
