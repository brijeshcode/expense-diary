<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Carbon\Exceptions\InvalidFormatException;

// An inclusive date window (whole days). Weeks start Monday; financial years run Apr-Mar.
final class Period
{
    private const VIEWS = ['week' => 'weekly', 'month' => 'monthly', 'year' => 'yearly', 'fy' => 'fy', 'range' => 'range', 'all' => 'all'];

    private function __construct(public readonly string $kind, public readonly CarbonImmutable $from, public readonly CarbonImmutable $to) {}

    public static function week(CarbonInterface $date): self
    {
        $from = CarbonImmutable::instance($date)->startOfDay()->startOfWeek(Carbon::MONDAY);

        return new self('week', $from, $from->addDays(6));
    }

    public static function month(CarbonInterface $date): self
    {
        $from = CarbonImmutable::instance($date)->startOfMonth()->startOfDay();

        return new self('month', $from, $from->endOfMonth()->startOfDay());
    }

    public static function year(CarbonInterface $date): self
    {
        $from = CarbonImmutable::instance($date)->startOfYear()->startOfDay();

        return new self('year', $from, $from->endOfYear()->startOfDay());
    }

    // Jan-Mar belong to the financial year that started the previous April.
    public static function fy(CarbonInterface $date): self
    {
        $date = CarbonImmutable::instance($date);
        $start = $date->month >= 4 ? $date->year : $date->year - 1;
        $from = CarbonImmutable::create($start, 4, 1)->startOfDay();

        return new self('fy', $from, $from->addYear()->subDay());
    }

    public static function range(CarbonInterface $from, CarbonInterface $to): self
    {
        [$from, $to] = [CarbonImmutable::instance($from)->startOfDay(), CarbonImmutable::instance($to)->startOfDay()];

        return $from->gt($to) ? new self('range', $to, $from) : new self('range', $from, $to);
    }

    public static function all(): self
    {
        return new self('all', CarbonImmutable::create(1900, 1, 1)->startOfDay(), CarbonImmutable::create(2999, 12, 31)->startOfDay());
    }

    /**
     * Reads ?view=weekly|monthly|yearly|fy|range|all with ?period= (or the legacy ?month=). A valid from+to pair always wins.
     * Anything invalid falls back to the current month.
     */
    public static function fromQuery(array $query, ?CarbonInterface $now = null): self
    {
        $now ??= now();
        $get = fn (string $key) => is_string($query[$key] ?? null) ? $query[$key] : '';
        $from = self::date($get('from'), 'Y-m-d');
        $to = self::date($get('to'), 'Y-m-d');
        $period = $get('period') ?: $get('month');

        if ($from && $to) {
            return self::range($from, $to);
        }

        return match ($get('view')) {
            'weekly' => self::week(self::date($period, 'Y-m-d') ?? $now),
            'yearly' => self::year(self::date($period, 'Y') ?? $now),
            'fy' => self::fy(self::date($period, 'Y')?->setMonth(4) ?? $now),
            'all' => self::all(),
            default => self::month(self::date($period, 'Y-m') ?? $now),
        };
    }

    /** Query string parts that rebuild this period with fromQuery(). */
    public function query(): array
    {
        $view = self::VIEWS[$this->kind];

        return match ($this->kind) {
            'week' => ['view' => $view, 'period' => $this->from->format('Y-m-d')],
            'month' => ['view' => $view, 'period' => $this->from->format('Y-m')],
            'year', 'fy' => ['view' => $view, 'period' => $this->from->format('Y')],
            'range' => ['view' => $view, 'from' => $this->from->format('Y-m-d'), 'to' => $this->to->format('Y-m-d')],
            'all' => ['view' => $view],
        };
    }

    /** The neighbouring period $n steps away (negative = earlier). A range moves by its own length; "all" has none. */
    public function shift(int $n): ?self
    {
        return match ($this->kind) {
            'week' => self::week($this->from->addWeeks($n)),
            'month' => self::month($this->from->addMonthsNoOverflow($n)),
            'year' => self::year($this->from->addYears($n)),
            'fy' => self::fy($this->from->addYears($n)),
            'range' => self::range($this->from->addDays($n * $this->days()), $this->to->addDays($n * $this->days())),
            'all' => null,
        };
    }

    public function hasSeries(): bool
    {
        return in_array($this->kind, ['week', 'month', 'year', 'fy'], true);
    }

    /** The last $count periods ending at this one, oldest first. */
    public function series(int $count = 6): array
    {
        return array_map(fn (int $i) => $this->shift($i), range(-($count - 1), 0));
    }

    /** How many periods (this one included) reach back to the one holding $first; weeks are capped at 104. */
    public function countSince(CarbonInterface $first): int
    {
        $first = CarbonImmutable::instance($first);
        $n = match ($this->kind) {
            'week' => (int) self::week($first)->from->diffInWeeks($this->from) + 1,
            'month' => ($this->from->year - $first->year) * 12 + $this->from->month - $first->month + 1,
            'year' => $this->from->year - $first->year + 1,
            'fy' => $this->from->year - self::fy($first)->from->year + 1,
            default => 1,
        };

        return max(1, min($n, $this->kind === 'week' ? 104 : 1200));
    }

    public function days(): int
    {
        return (int) $this->from->diffInDays($this->to) + 1;
    }

    /** Short bar label: "07 DEC", "DEC '26", "2026", "26-27". */
    public function label(): string
    {
        return match ($this->kind) {
            'week' => strtoupper($this->from->format('d M')),
            'month' => strtoupper($this->from->format("M 'y")),
            'year' => $this->from->format('Y'),
            'fy' => $this->from->format('y').'-'.$this->to->format('y'),
            default => $this->title(),
        };
    }

    public function title(): string
    {
        return match ($this->kind) {
            'week' => $this->from->format('d M').' - '.$this->to->format('d M Y'),
            'month' => $this->from->format('F Y'),
            'year' => $this->from->format('Y'),
            'fy' => $this->from->format('M y').' - '.$this->to->format('M y'),
            'range' => $this->from->format('d M Y').' - '.$this->to->format('d M Y'),
            'all' => 'All Transactions',
        };
    }

    /** For "X more than last week". */
    public function previousName(): string
    {
        return match ($this->kind) {
            'week' => 'last week',
            'month' => 'last month',
            'year' => 'last year',
            'fy' => 'last financial year',
            default => 'the previous period',
        };
    }

    // Strict parse: rejects overflow such as 2026-02-31.
    private static function date(string $value, string $format): ?CarbonImmutable
    {
        if (! preg_match('/^\d{4}(-\d{2}){0,2}$/', $value)) {
            return null;
        }
        try {
            $date = CarbonImmutable::createFromFormat('!'.$format, $value);
        } catch (InvalidFormatException) {
            return null;
        }

        return $date->format($format) === $value ? $date : null;
    }
}
