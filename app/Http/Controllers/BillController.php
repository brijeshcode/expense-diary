<?php

namespace App\Http\Controllers;

use App\Actions\Bill\DueBills;
use App\Actions\Bill\PayBill;
use App\Actions\Bill\SaveBill;
use App\Models\Bill;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BillController extends Controller
{
    public function index(Request $request, DueBills $due): View|RedirectResponse
    {
        $scope = $this->scope($request);
        if (! $request->user()->holderFor($scope)) {
            return redirect()->route('household.index');
        }

        return view('bills.index', [
            'scope' => $scope,
            'groups' => $due->active($request->user(), $scope)->groupBy(fn (Bill $b) => $b->status()),
            'accounts' => $request->user()->accounts()->where('archived', false)->orderBy('name')->get(),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        $scope = $this->scope($request);
        if (! $request->user()->holderFor($scope)) {
            return redirect()->route('household.index');
        }

        return $this->form($request, new Bill(['frequency' => 'monthly', 'start_date' => now(), 'active' => true]), $scope);
    }

    public function store(Request $request, SaveBill $action): RedirectResponse
    {
        $scope = $this->scope($request);
        $action->handle($request->user(), $scope, $this->data($request));

        return redirect()->route('bills.index', ['scope' => $scope])->with('status', 'Bill saved.');
    }

    public function edit(Request $request, Bill $bill): View
    {
        $this->authorize('manage', $bill);

        return $this->form($request, $bill, $bill->isFamily() ? 'family' : 'personal');
    }

    public function update(Request $request, Bill $bill, SaveBill $action): RedirectResponse
    {
        $this->authorize('manage', $bill);
        $scope = $bill->isFamily() ? 'family' : 'personal';
        $action->handle($request->user(), $scope, $this->data($request), $bill);

        return redirect()->route('bills.index', ['scope' => $scope])->with('status', 'Bill saved.');
    }

    public function destroy(Bill $bill): RedirectResponse
    {
        $this->authorize('manage', $bill);
        $scope = $bill->isFamily() ? 'family' : 'personal';
        $bill->delete();

        return redirect()->route('bills.index', ['scope' => $scope])->with('status', 'Bill deleted.');
    }

    public function pay(Request $request, Bill $bill, PayBill $action): RedirectResponse
    {
        $this->authorize('manage', $bill);
        $request->validate(['date' => ['required', 'date'], 'account_id' => ['nullable', 'integer']]);
        $action->handle($request->user(), $bill, $this->amount($request), $request->input('date'), $request->integer('account_id') ?: null);

        return redirect()->route('bills.index', ['scope' => $bill->isFamily() ? 'family' : 'personal'])->with('status', 'Bill paid.');
    }

    private function form(Request $request, Bill $bill, string $scope): View
    {
        $holder = $request->user()->holderFor($scope);

        return view('bills.form', [
            'bill' => $bill, 'scope' => $scope,
            'categories' => $holder->categories()->where('type', 'expense')->orderBy('name')->get(),
            'accounts' => $request->user()->accounts()->where('archived', false)->orderBy('name')->get(),
        ]);
    }

    private function data(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category_id' => ['required', 'integer'],
            'account_id' => ['nullable', 'integer'],
            'frequency' => ['required', 'in:monthly,quarterly,yearly,once'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        return $data + ['amount' => $this->amount($request)];
    }

    private function amount(Request $request): int
    {
        return Money::tryParse((string) $request->input('amount')) ?: throw ValidationException::withMessages(['amount' => 'Enter an amount greater than zero, e.g. 1500']);
    }

    private function scope(Request $request): string
    {
        return $request->input('scope', $request->query('scope')) === 'family' ? 'family' : 'personal';
    }
}
