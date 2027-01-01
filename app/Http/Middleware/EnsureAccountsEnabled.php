<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountsEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->accounts_enabled) {
            return redirect()->route('settings.show')->with('status', __('Enable accounts in Settings.'));
        }

        return $next($request);
    }
}
