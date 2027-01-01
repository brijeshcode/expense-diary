<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureModuleEnabled
{
    public function handle(Request $request, Closure $next, string $module): Response
    {
        if (! $request->user()?->{$module.'_enabled'}) {
            return redirect()->route('settings.show')->with('status', __('Enable :module in Settings.', ['module' => $module]));
        }

        return $next($request);
    }
}
