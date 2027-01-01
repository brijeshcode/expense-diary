<?php

namespace App\Actions\Import;

// Format-tolerant CSV reading: BOM, non-UTF-8, comma/semicolon/tab, quoted fields.
class CsvReader
{
    /** @return array{headers: list<string>, rows: list<list<string>>} */
    public function read(string $contents): array
    {
        $contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents);
        if (! mb_check_encoding($contents, 'UTF-8')) {
            $contents = mb_convert_encoding($contents, 'UTF-8', 'Windows-1252');
        }

        $firstLine = strtok($contents, "\n") ?: '';
        $counts = [',' => substr_count($firstLine, ','), ';' => substr_count($firstLine, ';'), "\t" => substr_count($firstLine, "\t")];
        $delimiter = array_search(max($counts), $counts);

        $stream = fopen('php://memory', 'r+');
        fwrite($stream, $contents);
        rewind($stream);

        $rows = [];
        while (($row = fgetcsv($stream, 0, $delimiter, '"', '')) !== false) {
            $row = array_map(fn ($v) => trim((string) $v), $row);
            if (array_filter($row, fn ($v) => $v !== '')) {
                $rows[] = $row;
            }
        }
        fclose($stream);

        $headers = array_shift($rows) ?? [];

        return ['headers' => $headers, 'rows' => $rows];
    }
}
