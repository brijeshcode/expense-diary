<?php

namespace App\Actions\Transaction;

use App\Models\Transaction;
use App\Models\User;
use App\Support\Money;
use App\Support\Period;
use Generator;

class ExportTransactions
{
    public const HEADER = ['Date', 'Type', 'Scope', 'Description', 'Category', 'Account', 'Amount', 'Note', 'Added by'];

    public function __construct(private ListTransactions $list) {}

    /** CSV rows (header first) for the same filtered, scoped set the list shows, oldest first. Amount is rupees from paise, no float. */
    public function rows(User $user, string $scope, Period $period, array $filters = []): Generator
    {
        yield self::HEADER;

        $query = $this->list->query($user, $scope, $period, $filters)->with(['category', 'account', 'creator'])->orderBy('date')->orderBy('id');

        foreach ($query->lazy(500) as $t) {
            /** @var Transaction $t */
            yield [
                $t->date->toDateString(), $t->type->value, $t->scope->value, self::safe($t->description),
                self::safe($t->category?->name), $t->creator?->accounts_enabled ? self::safe($t->account?->name) : '', Money::toInput($t->amount), self::safe($t->note), self::safe($t->creator?->name),
            ];
        }
    }

    // Spreadsheet apps run cells starting with = + - @ as formulas; a leading quote keeps them as text.
    public static function safe(?string $value): ?string
    {
        return $value !== null && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
