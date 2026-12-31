<?php

namespace App\Http\Controllers;

use App\Actions\Transaction\ListTransactions;
use App\Actions\Transaction\SaveTransaction;
use App\Actions\Transaction\SuggestDescriptions;
use App\Http\Requests\TransactionRequest;
use App\Models\Transaction;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransactionController extends Controller
{
    // "My Money": personal transactions plus the user's own accounts.
    public function index(Request $request, ListTransactions $list): View
    {
        $month = $this->month($request);
        $accounts = $request->user()->accounts()->where('archived', false)->orderBy('name')->get();

        return view('transactions.index', $list->handle($request->user(), 'personal', $month) + [
            'scope' => 'personal', 'month' => $month, 'accounts' => $accounts, 'household' => null,
        ]);
    }

    // "Family": the household's transactions. The household comes from membership, never from the URL.
    public function family(Request $request, ListTransactions $list): View|RedirectResponse
    {
        $household = $request->user()->household();
        if (! $household) {
            return redirect()->route('household.index');
        }
        $month = $this->month($request);

        return view('transactions.index', $list->handle($request->user(), 'family', $month) + [
            'scope' => 'family', 'month' => $month, 'accounts' => collect(), 'household' => $household,
        ]);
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
        $route = $transaction->scope->value === 'family' ? 'transactions.family' : 'dashboard';

        return redirect()->route($route, ['month' => $transaction->date->format('Y-m')]);
    }

    private function month(Request $request): Carbon
    {
        $input = (string) $request->query('month');
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $input) ? Carbon::createFromFormat('!Y-m', $input) : null;

        return $month ?? now()->startOfMonth();
    }
}
