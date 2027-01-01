<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

final class SiteStat
{
    /** Atomically add one to a counter (created on first use) and return the new value. */
    public static function hit(string $key): int
    {
        DB::table('site_stats')->insertOrIgnore(['key' => $key, 'value' => 0]);
        DB::table('site_stats')->where('key', $key)->increment('value');

        return (int) DB::table('site_stats')->where('key', $key)->value('value');
    }

    /** 1234567 -> "12,34,567" (Indian grouping). */
    public static function group(int $n): string
    {
        return ltrim(Money::whole($n * 100), '₹');
    }
}
