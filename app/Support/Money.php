<?php

namespace App\Support;

use InvalidArgumentException;

// Money is integer paise everywhere. Parsing uses string/integer math only, never floats.
final class Money
{
    /** "1,234.5" -> 123450. Returns null for anything that is not a plain non-negative amount with up to 2 decimals. */
    public static function tryParse(string $input): ?int
    {
        $value = str_replace([',', ' '], '', trim($input));

        if (! preg_match('/^(?=\d|\.\d)(\d{1,12})?(?:\.(\d{1,2}))?$/', $value, $m)) {
            return null;
        }

        return (int) ($m[1] ?? 0) * 100 + (int) str_pad($m[2] ?? '', 2, '0');
    }

    public static function parse(string $input): int
    {
        return self::tryParse($input) ?? throw new InvalidArgumentException("Invalid amount: {$input}");
    }

    /** 12345678 -> "₹1,23,456.78" (Indian grouping). */
    public static function format(int $paise): string
    {
        $abs = abs($paise);
        $rupees = (string) intdiv($abs, 100);
        $last3 = substr($rupees, -3);
        $rest = substr($rupees, 0, -3);
        if ($rest !== '') {
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $last3 = $rest.','.$last3;
        }

        return ($paise < 0 ? '-' : '').'₹'.$last3.'.'.str_pad((string) ($abs % 100), 2, '0', STR_PAD_LEFT);
    }

    /** 12345678 -> "₹1,23,456" (no decimals, for chart labels). */
    public static function whole(int $paise): string
    {
        return preg_replace('/\.\d\d$/', '', self::format($paise));
    }

    /** part/whole in basis points (1% = 100), truncated. 0 when whole is 0. */
    public static function basisPoints(int $part, int $whole): int
    {
        return $whole > 0 ? intdiv($part * 10000, $whole) : 0;
    }

    /** Share as a 2-decimal percent string with integer math only: (1, 3) -> "33.33". */
    public static function percent(int $part, int $whole): string
    {
        $bp = self::basisPoints($part, $whole);

        return intdiv($bp, 100).'.'.str_pad((string) ($bp % 100), 2, '0', STR_PAD_LEFT);
    }

    /** 12345 -> "123.45", for pre-filling form inputs. */
    public static function toInput(int $paise): string
    {
        if ($paise < 0) {
            return '-'.self::toInput(-$paise);
        }

        return intdiv($paise, 100).'.'.str_pad((string) ($paise % 100), 2, '0', STR_PAD_LEFT);
    }
}
