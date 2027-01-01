<?php

namespace App\Http\Controllers;

use App\Actions\Import\CsvReader;
use App\Actions\Import\ImportMapper;
use App\Actions\Import\RunImport;
use App\Models\Category;
use App\Models\User;
use App\Support\ImportStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportController extends Controller
{
    public function __construct(private CsvReader $reader, private ImportMapper $mapper) {}

    public function create(Request $request): View
    {
        return view('import.create', ['household' => $request->user()->household()]);
    }

    public function upload(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'extensions:csv,txt,tsv', 'max:10240'],
            'scope' => ['required', 'in:personal,family'],
        ]);
        if ($data['scope'] === 'family' && ! $request->user()->household()) {
            throw ValidationException::withMessages(['scope' => 'Join a family group to import family transactions.']);
        }

        $contents = $request->file('file')->get();
        $csv = $this->reader->read($contents);
        if (! $csv['headers'] || ! $csv['rows']) {
            throw ValidationException::withMessages(['file' => 'The file has no data rows.']);
        }

        $id = ImportStore::put($request->user()->id, $contents);
        ImportStore::saveMeta($request->user()->id, $id, ['scope' => $data['scope']]);

        return redirect()->route('import.map', $id);
    }

    public function map(Request $request, string $id): View
    {
        [$csv, $meta] = $this->load($request, $id);
        $mv = $this->mapper->moneyviewColumns($csv['headers']);
        $mapping = $meta['mapping'] ?? ($mv ? $this->mapper->moneyviewMapping($mv) : $this->mapper->autoMap($csv['headers']));
        $format = $meta['format'] ?? $this->mapper->detectDateFormat(isset($mapping['date']) ? array_column($csv['rows'], $mapping['date']) : []);

        return view('import.map', [
            'id' => $id, 'csv' => $csv, 'mapping' => $mapping, 'moneyview' => (bool) $mv, 'format' => $format,
            'preview' => array_slice($csv['rows'], 0, 5), 'formats' => ImportMapper::DATE_FORMATS, 'fields' => ImportMapper::FIELDS,
        ]);
    }

    public function saveMap(Request $request, string $id): RedirectResponse
    {
        [$csv, $meta] = $this->load($request, $id);
        $data = $request->validate([
            'mapping' => ['required', 'array'],
            'mapping.*' => ['nullable', 'integer', 'between:0,'.max(0, count($csv['headers']) - 1)],
            'format' => ['required', 'in:'.implode(',', ImportMapper::DATE_FORMATS)],
        ]);
        $mapping = array_map(fn ($v) => $v === null ? null : (int) $v, array_intersect_key($data['mapping'], array_flip(ImportMapper::FIELDS)));

        if (($mapping['date'] ?? null) === null) {
            throw ValidationException::withMessages(['mapping.date' => 'Choose the date column.']);
        }
        if (($mapping['amount'] ?? null) === null && ($mapping['debit'] ?? null) === null && ($mapping['credit'] ?? null) === null) {
            throw ValidationException::withMessages(['mapping.amount' => 'Choose the amount column (or debit/credit columns).']);
        }

        ImportStore::saveMeta($request->user()->id, $id, ['mapping' => $mapping, 'format' => $data['format']] + $meta);

        return redirect()->route('import.categories', $id);
    }

    public function categories(Request $request, string $id, RunImport $import): View|RedirectResponse
    {
        [$csv, $meta] = $this->load($request, $id);
        if (! isset($meta['mapping'])) {
            return redirect()->route('import.map', $id);
        }
        $user = $request->user();
        $parsed = $this->mapper->parseRows($csv['rows'], $meta['mapping'], $meta['format'], $mv = $this->mapper->moneyviewColumns($csv['headers']));

        return view('import.categories', $import->plan($user, $meta['scope'], $parsed, (bool) $mv) + [
            'id' => $id, 'scope' => $meta['scope'], 'total' => count($parsed), 'invalid' => count(array_filter($parsed, fn ($p) => $p['error'])),
            'existingCategories' => $this->scopeCategories($user, $meta['scope']),
            'ownAccounts' => $user->accounts()->where('archived', false)->orderBy('name')->get(),
        ]);
    }

    public function run(Request $request, string $id, RunImport $import): RedirectResponse
    {
        [$csv, $meta] = $this->load($request, $id);
        if (! isset($meta['mapping'])) {
            return redirect()->route('import.map', $id);
        }
        $data = $request->validate(['categories' => ['array'], 'categories.*' => ['string'], 'accounts' => ['array'], 'accounts.*' => ['string']]);

        $parsed = $this->mapper->parseRows($csv['rows'], $meta['mapping'], $meta['format'], $mv = $this->mapper->moneyviewColumns($csv['headers']));
        $result = $import->handle($request->user(), $meta['scope'], $parsed, $data['categories'] ?? [], $data['accounts'] ?? [], (bool) $mv);
        ImportStore::delete($request->user()->id, $id);

        return redirect()->route('import.result')->with('import_result', $result);
    }

    public function result(Request $request): View|RedirectResponse
    {
        $result = $request->session()->get('import_result');

        return $result ? view('import.result', ['result' => $result]) : redirect()->route('import.create');
    }

    public function skipped(Request $request): StreamedResponse
    {
        $skipped = $request->session()->get('import_result.skipped', []);

        return response()->streamDownload(function () use ($skipped) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Row', 'Reason'], ',', '"', '');
            foreach ($skipped as $s) {
                fputcsv($out, [$s['row'], $s['reason']], ',', '"', '');
            }
            fclose($out);
        }, 'skipped-rows.csv', ['Content-Type' => 'text/csv']);
    }

    private function load(Request $request, string $id): array
    {
        $uid = $request->user()->id;
        abort_unless(ImportStore::exists($uid, $id), 404);

        return [$this->reader->read(ImportStore::contents($uid, $id)), ImportStore::meta($uid, $id)];
    }

    private function scopeCategories(User $user, string $scope)
    {
        $holder = $user->holderFor($scope);

        return Category::query()
            ->when($scope === 'family', fn ($q) => $q->where('household_id', $holder?->id ?? 0), fn ($q) => $q->where('user_id', $user->id))
            ->orderBy('name')->get(['id', 'name', 'type']);
    }
}
