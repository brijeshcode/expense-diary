<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePinUnlocked
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->pin_hash) {
            $last = (int) $request->session()->get('pin_last_activity', 0);

            if (! $last || now()->timestamp - $last > $user->pin_timeout_minutes * 60) {
                if ($request->isMethod('get') && ! $request->expectsJson()) {
                    $request->session()->put('url.intended', $request->fullUrl());
                }

                return redirect()->route('pin.show');
            }

            $request->session()->put('pin_last_activity', now()->timestamp);
        }

        return $next($request);
    }
}
