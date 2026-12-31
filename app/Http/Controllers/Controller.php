<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

abstract class Controller
{
    use AuthorizesRequests;

    // ?month=YYYY-MM, defaulting to the current month.
    protected function month(Request $request): Carbon
    {
        $input = (string) $request->query('month');
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $input) ? Carbon::createFromFormat('!Y-m', $input) : null;

        return $month ?? now()->startOfMonth();
    }
}
