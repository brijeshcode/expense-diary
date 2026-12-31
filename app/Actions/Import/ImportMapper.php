<?php

namespace App\Actions\Import;

use App\Support\Money;
use DateTime;

// Turns raw CSV rows into normalized transaction data, or a skip reason. No DB access.
class ImportMapper
{
    public const FIELDS = ['date', 'amount', 'debit', 'credit', 'description', 'category', 'account', 'type', 'note'];

    public const DATE_FORMATS = ['d/m/Y', 'd-m-Y', 'd M Y', 'Y-m-d', 'd/m/y', 'm/d/Y'];

    private const ALIASES = [
        'date' => ['date', 'transaction date', 'txn date'],
        'amount' => ['amount', 'amt'],
        'debit' => ['debit', 'withdrawal', 'dr'],
        'credit' => ['credit', 'deposit', 'cr'],
        'description' => ['description', 'merchant', 'place', 'where', 'title', 'narration'],
        'category' => ['category'],
        'account' => ['account', 'mode', 'payment mode'],
        'type' => ['type', 'spend income', 'transaction type'],
        'note' => ['note', 'notes', 'remarks'],
    ];

    /** @return array<string, ?int> field => column index */
    public function autoMap(array $headers): array
    {
        $normalized = array_map(fn ($h) => trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower($h))), $headers);
        $map = [];
        foreach (self::ALIASES as $field => $aliases) {
            $map[$field] = null;
            foreach ($aliases as $alias) {
                if (($i = array_search($alias, $normalized, true)) !== false) {
                    $map[$field] = $i;
                    break;
                }
            }
        }

        return $map;
    }

    /** First format (day-first preferred) that parses the most values. */
    public function detectDateFormat(array $values): string
    {
        $best = self::DATE_FORMATS[0];
        $bestCount = -1;
        foreach (self::DATE_FORMATS as $format) {
            $count = count(array_filter($values, fn ($v) => $this->parseDate($v, $format) !== null));
            if ($count > $bestCount) {
                [$best, $bestCount] = [$format, $count];
            }
        }

        return $best;
    }

    public function parseDate(string $value, string $format): ?string
    {
        $value = trim(preg_replace('/[T\s]+\d{1,2}:\d{2}(:\d{2})?(\.\d+)?(\s?[AaPp][Mm])?Z?$/', '', trim($value)));
        $date = DateTime::createFromFormat('!'.$format, $value);
        $errors = DateTime::getLastErrors();
        if (! $date || ($errors && ($errors['warning_count'] || $errors['error_count']))) {
            return null;
        }
        $year = (int) $date->format('Y');

        return $year >= 1970 && $year <= 2100 ? $date->format('Y-m-d') : null;
    }

    /** @return array{paise: ?int, negative: bool, dr: bool, cr: bool} */
    public function parseAmount(string $value): array
    {
        $v = trim($value);
        $negative = str_contains($v, '-') || (str_starts_with($v, '(') && str_ends_with($v, ')'));
        $dr = (bool) preg_match('/dr\.?$/i', $v);
        $cr = (bool) preg_match('/cr\.?$/i', $v);
        $clean = preg_replace('/₹|rs\.?|inr|dr\.?$|cr\.?$|[()+\-]/iu', '', $v);

        $clean = trim($clean);
        if (preg_match('/^\d+,\d{1,2}$/', $clean)) { // European decimal comma: "150,50"
            $clean = str_replace(',', '.', $clean);
        }

        return ['paise' => Money::tryParse($clean), 'negative' => $negative, 'dr' => $dr, 'cr' => $cr];
    }

    /** expense|income|transfer, or null when unrecognised. */
    public function inferType(string $value): ?string
    {
        return match (strtolower(trim($value))) {
            'expense', 'expenses', 'debit', 'spend', 'spent', 'dr', 'withdrawal' => 'expense',
            'income', 'credit', 'cr', 'earn', 'deposit' => 'income',
            'transfer', 'transfers' => 'transfer',
            default => null,
        };
    }

    // "Food & Dining" == "food and dining"; "A / B" == "a/b".
    public function normalizeName(string $name): string
    {
        $n = preg_replace('/\s*&\s*/', ' and ', mb_strtolower($name));
        $n = preg_replace('/\s*\/\s*/', '/', $n);

        return trim(preg_replace('/\s+/', ' ', $n));
    }

    /**
     * Row numbers are spreadsheet rows (the header is row 1).
     *
     * @param  list<list<string>>  $rows
     * @return list<array{row: int, error: ?string, data: ?array}>
     */
    public function parseRows(array $rows, array $mapping, string $dateFormat): array
    {
        $out = [];
        foreach ($rows as $i => $row) {
            $parsed = $this->parseRow($row, $mapping, $dateFormat);
            $out[] = ['row' => $i + 2, 'error' => $parsed['error'] ?? null, 'data' => $parsed['data'] ?? null];
        }

        return $out;
    }

    private function parseRow(array $row, array $m, string $dateFormat): array
    {
        $cell = fn (string $f) => ($m[$f] ?? '') !== '' ? trim($row[(int) $m[$f]] ?? '') : '';

        $date = $this->parseDate($cell('date'), $dateFormat);
        if ($date === null) {
            return ['error' => 'Invalid date "'.$cell('date').'"'];
        }

        $typeRaw = $cell('type');
        $type = $typeRaw !== '' ? $this->inferType($typeRaw) : null;
        if ($typeRaw !== '' && $type === null) {
            return ['error' => 'Unknown type "'.$typeRaw.'"'];
        }
        if ($type === 'transfer') {
            return ['error' => 'Transfers are not imported'];
        }

        $amountRaw = $cell('amount');
        $debitRaw = $cell('debit');
        $creditRaw = $cell('credit');
        $hasSplit = ($m['debit'] ?? '') !== '' || ($m['credit'] ?? '') !== '';

        if ($amountRaw === '' && $hasSplit) {
            $isDebit = $debitRaw !== '' && ($this->parseAmount($debitRaw)['paise'] ?? 0) > 0;
            $isCredit = $creditRaw !== '' && ($this->parseAmount($creditRaw)['paise'] ?? 0) > 0;
            if ($isDebit === $isCredit) {
                return ['error' => $isDebit ? 'Both debit and credit are filled' : 'Invalid or missing debit/credit amount'];
            }
            $a = $this->parseAmount($isDebit ? $debitRaw : $creditRaw);
            $type = $isDebit ? 'expense' : 'income';
        } else {
            $a = $this->parseAmount($amountRaw);
            // ponytail: a plain positive amount with no type column or Cr marker is treated as an expense
            $type ??= $a['cr'] ? 'income' : 'expense';
        }

        if (! $a['paise']) {
            return ['error' => 'Invalid amount "'.($amountRaw ?: $debitRaw.$creditRaw).'"'];
        }

        $description = mb_substr($cell('description'), 0, 120);
        $note = mb_substr($cell('note'), 0, 255);

        return ['data' => [
            'date' => $date, 'type' => $type, 'amount' => $a['paise'],
            'description' => $description !== '' ? $description : null,
            'category' => $cell('category'), 'account' => $cell('account'),
            'note' => $note !== '' ? $note : null,
        ]];
    }
}
