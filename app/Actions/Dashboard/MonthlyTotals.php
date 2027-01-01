<?php

namespace App\Actions\Dashboard;

use App\Models\Transaction;
use App\Models\User;
use App\Support\Period;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The one place that sums transactions for reports: income/expense totals and per-category expense totals
 * for a holder (the user, or their household), bucketed by month. Months older than OLD_YEARS are read from
 * the cache (one grouped query fills the missing ones); recent months are always queried fresh, in one query.
 * Writes to old rows bump the holder's version (Transaction::booted, RunImport), which retires the cached months.
 */
class MonthlyTotals
{
    public const OLD_YEARS = 3;

    /** First day of the oldest month that still counts as recent. */
    public static function cutoff(): CarbonImmutable
    {
        return CarbonImmutable::instance(now())->subYears(self::OLD_YEARS)->startOfMonth()->startOfDay();
    }

    public static function isOld(CarbonInterface $date): bool
    {
        return CarbonImmutable::instance($date)->startOfDay()->lt(self::cutoff());
    }

    /** @param array{0:string,1:int} $holder ['user'|'household', id] */
    public static function bump(array $holder): void
    {
        Cache::forever(self::versionKey($holder), self::version($holder) + 1);
    }

    /**
     * Totals (paise) for each month from..to, keyed 'Y-m'.
     *
     * @return array<string, array{expense:int, income:int, cat:array<int,int>}>
     */
    public function months(User $user, string $scope, CarbonInterface $from, CarbonInterface $to): array
    {
        $keys = [];
        for ($m = CarbonImmutable::instance($from)->startOfMonth(); $m->lte($to); $m = $m->addMonth()) {
            $keys[] = $m->format('Y-m');
        }
        $holder = $this->holder($user, $scope);
        if (! $holder || ! $keys) {
            return array_fill_keys($keys, self::empty());
        }

        $cutoff = self::cutoff()->format('Y-m');
        $old = array_values(array_filter($keys, fn ($k) => $k < $cutoff));
        $recent = array_values(array_filter($keys, fn ($k) => $k >= $cutoff));
        $result = [];

        if ($recent) {
            $by = $this->bucket($this->grouped($user, $scope, $recent[0].'-01', $this->monthEnd(end($recent)), '%Y-%m'));
            foreach ($recent as $k) {
                $result[$k] = $by[$k] ?? self::empty();
            }
        }

        if ($old) {
            $version = self::version($holder);
            $cacheKey = fn (string $k) => "agg:{$holder[0]}:{$holder[1]}:v{$version}:{$k}";
            $cached = Cache::many(array_map($cacheKey, $old));
            $missing = array_values(array_filter($old, fn ($k) => ! is_array($cached[$cacheKey($k)] ?? null)));
            $by = $missing ? $this->bucket($this->grouped($user, $scope, $missing[0].'-01', $this->monthEnd(end($missing)), '%Y-%m')) : [];
            foreach ($old as $k) {
                if (in_array($k, $missing, true)) {
                    $result[$k] = $by[$k] ?? self::empty();
                    Cache::forever($cacheKey($k), $result[$k]);
                } else {
                    $result[$k] = $cached[$cacheKey($k)];
                }
            }
        }
        ksort($result);

        return $result;
    }

    /** @return array{expense:int, income:int, cat:array<int,int>} */
    public function period(User $user, string $scope, Period $period): array
    {
        return $this->series($user, $scope, [$period])[0];
    }

    /**
     * Totals for each period, in the order given. Month, year, FY and all run off the month buckets (old ones cached);
     * weeks are not month-aligned so they use one daily grouped query; custom ranges one plain query each.
     *
     * @param  list<Period>  $periods  all of one kind
     * @return list<array{expense:int, income:int, cat:array<int,int>}>
     */
    public function series(User $user, string $scope, array $periods): array
    {
        $from = min(array_map(fn (Period $p) => $p->from, $periods));
        $to = max(array_map(fn (Period $p) => $p->to, $periods));

        return match ($periods[0]->kind) {
            'range' => array_map(fn (Period $p) => $this->sum(
                $this->bucket($this->grouped($user, $scope, $p->from->toDateString(), $p->to->toDateString(), null))
            ), $periods),
            'week' => $this->sums(
                $this->bucket($this->grouped($user, $scope, $from->toDateString(), $to->toDateString(), '%Y-%m-%d')), $periods, 'Y-m-d'
            ),
            'all' => array_map(function () use ($user, $scope) {
                $span = $this->span($user, $scope);

                return $this->sum($span ? $this->months($user, $scope, $span[0], $span[1]) : []);
            }, $periods),
            default => $this->sums($this->months($user, $scope, $from, $to), $periods, 'Y-m'),
        };
    }

    /** First and last transaction dates of the holder, or null when there are none. @return array{0:CarbonImmutable,1:CarbonImmutable}|null */
    public function span(User $user, string $scope): ?array
    {
        $row = Transaction::query()->inScope($user, $scope)->selectRaw('min(date) as first, max(date) as last')->toBase()->first();

        return $row?->first ? [CarbonImmutable::parse($row->first), CarbonImmutable::parse($row->last)] : null;
    }

    private static function empty(): array
    {
        return ['expense' => 0, 'income' => 0, 'cat' => []];
    }

    /** @return array{0:string,1:int}|null */
    private function holder(User $user, string $scope): ?array
    {
        $holder = $user->holderFor($scope);

        return $holder ? [$scope === 'family' ? 'household' : 'user', $holder->id] : null;
    }

    private static function versionKey(array $holder): string
    {
        return "agg-ver:{$holder[0]}:{$holder[1]}";
    }

    private static function version(array $holder): int
    {
        return (int) Cache::get(self::versionKey($holder), 1);
    }

    private function monthEnd(string $ym): string
    {
        return CarbonImmutable::createFromFormat('!Y-m', $ym)->endOfMonth()->toDateString();
    }

    /** One grouped query: bucket key ($format, or a constant), type, category, sum. Transfers are excluded. */
    private function grouped(User $user, string $scope, string $from, string $to, ?string $format): Collection
    {
        $expr = match (true) {
            $format === null => "'all'",
            DB::connection()->getDriverName() === 'sqlite' => "strftime('{$format}', date)",
            default => "date_format(date, '{$format}')",
        };

        return Transaction::query()->inScope($user, $scope)
            ->whereIn('type', ['expense', 'income'])->where('date', '>=', $from)->where('date', '<', CarbonImmutable::parse($to)->addDay()->toDateString())
            ->selectRaw("{$expr} as bucket, type, category_id, sum(amount) as total")
            ->groupByRaw("{$expr}, type, category_id")->toBase()->get();
    }

    private function bucket(Collection $rows): array
    {
        $by = [];
        foreach ($rows as $r) {
            $b = &$by[$r->bucket];
            $b ??= self::empty();
            if ($r->type === 'income') {
                $b['income'] += (int) $r->total;
            } else {
                $b['expense'] += (int) $r->total;
                if ($r->category_id !== null) {
                    $b['cat'][$r->category_id] = ($b['cat'][$r->category_id] ?? 0) + (int) $r->total;
                }
            }
            unset($b);
        }

        return $by;
    }

    private function sums(array $buckets, array $periods, string $format): array
    {
        return array_map(fn (Period $p) => $this->sum($buckets, $p->from->format($format), $p->to->format($format)), $periods);
    }

    /** Sum of the buckets whose key lies within [$fromKey, $toKey]; no bounds = everything. */
    private function sum(array $buckets, string $fromKey = '', string $toKey = '~'): array
    {
        $out = self::empty();
        foreach ($buckets as $key => $b) {
            if ($key < $fromKey || $key > $toKey) {
                continue;
            }
            $out['expense'] += $b['expense'];
            $out['income'] += $b['income'];
            foreach ($b['cat'] as $id => $amount) {
                $out['cat'][$id] = ($out['cat'][$id] ?? 0) + $amount;
            }
        }

        return $out;
    }
}
