<?php

namespace App\Http\Controllers;

use App\Actions\Transaction\ExportTransactions;
use App\Actions\Transaction\ListTransactions;
use App\Actions\Transaction\SaveTransaction;
use App\Actions\Transaction\SuggestDescriptions;
use App\Http\Requests\TransactionFilterRequest;
use App\Http\Requests\TransactionRequest;
use App\Models\Transaction;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransactionController extends Controller
{
    // "My Money": personal transactions plus the user's own accounts.
    public function index(TransactionFilterRequest $request, ListTransactions $list): View|Response
    {
        return $this->list($request, $list, 'personal');
    }

    // "Family": the household's transactions. The household comes from membership, never from the URL.
    public function family(TransactionFilterRequest $request, ListTransactions $list): View|Response|RedirectResponse
    {
        return $request->user()->household() ? $this->list($request, $list, 'family') : redirect()->route('household.index');
    }

    // CSV of the current filtered list; ?scope=family needs a household.
    public function export(TransactionFilterRequest $request, ExportTransactions $export): StreamedResponse|RedirectResponse
    {
        $scope = $request->query('scope') === 'family' ? 'family' : 'personal';
        if ($scope === 'family' && ! $request->user()->household()) {
            return redirect()->route('household.index');
        }
        $period = $request->period();
        $range = $period->kind === 'all' ? 'all' : $period->from->toDateString().'-'.$period->to->toDateString();

        return response()->streamDownload(function () use ($export, $request, $scope, $period) {
            $out = fopen('php://output', 'w');
            foreach ($export->rows($request->user(), $scope, $period, $request->filters()) as $row) {
                fputcsv($out, $row, ',', '"', '');
            }
            fclose($out);
        }, "transactions-{$scope}-{$range}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // JSON for the description autocomplete; scoped to the caller's own / household transactions.
    public function suggestions(Request $request, SuggestDescriptions $action): JsonResponse
    {
        $type = $request->query('type') === 'income' ? 'income' : 'expense';
        $scope = $request->query('scope') === 'family' ? 'family' : 'personal';

        return response()->json($action->handle($request->user(), $scope, $type, (string) $request->query('q')));
    }

    public function create(Request $request): View
    {
        $scope = $request->query('scope') === 'family' ? 'family' : 'personal';

        return $this->form($request, new Transaction(['type' => 'expense', 'scope' => $scope, 'date' => now()]));
    }

    public function store(TransactionRequest $request, SaveTransaction $action): RedirectResponse
    {
        $transaction = $action->handle($request->user(), $request->transactionData());

        return $this->backToList($transaction);
    }

    public function edit(Request $request, Transaction $transaction): View
    {
        $this->authorize('manage', $transaction);

        return $this->form($request, $transaction);
    }

    public function update(TransactionRequest $request, Transaction $transaction, SaveTransaction $action): RedirectResponse
    {
        $this->authorize('manage', $transaction);
        $action->handle($request->user(), $request->transactionData(), $transaction);

        return $this->backToList($transaction);
    }

    public function destroy(Transaction $transaction): RedirectResponse
    {
        $this->authorize('manage', $transaction);
        $transaction->delete();

        return $this->backToList($transaction);
    }

    private function list(TransactionFilterRequest $request, ListTransactions $list, string $scope): View|Response
    {
        $user = $request->user();
        $household = $user->household();
        $filters = $request->filters();
        $period = $request->period();

        $data = $list->handle($user, $scope, $period, $filters);
        $data['transactions']->appends('after', $data['transactions']->getCollection()->last()?->date->format('Y-m'));
        $data['after'] = (string) $request->query('after');

        if ($request->ajax() || $request->boolean('fragment')) {
            return response(view('transactions._rows', $data + ['isFamily' => $scope === 'family']))
                ->header('X-Next-Url', (string) $data['transactions']->nextPageUrl());
        }

        return view('transactions.index', $data + [
            'scope' => $scope, 'period' => $period, 'filters' => $filters,
            'household' => $scope === 'family' ? $household : null,
            'filterAccounts' => $user->accounts()->orderBy('name')->get(),
            'filterCategories' => $user->holderFor($scope)->categories()->orderBy('name')->get(),
            'members' => $scope === 'family' ? $household->users()->orderBy('name')->get() : collect(),
        ]);
    }

    private function form(Request $request, Transaction $transaction): View
    {
        $user = $request->user();
        $household = $user->household();

        return view('transactions.form', [
            'transaction' => $transaction,
            'amountInput' => $transaction->exists ? Money::toInput($transaction->amount) : '',
            'accounts' => $user->accounts()->where('archived', false)->orderBy('name')->get(),
            'personalCategories' => $user->categories()->orderBy('name')->get(),
            'familyCategories' => $household ? $household->categories()->orderBy('name')->get() : collect(),
            'hasHousehold' => (bool) $household,
        ]);
    }

    private function backToList(Transaction $transaction): RedirectResponse
    {
        $route = $transaction->scope->value === 'family' ? 'transactions.family' : 'transactions.index';

        return redirect()->route($route, ['month' => $transaction->date->format('Y-m')]);
    }
}
