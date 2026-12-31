<?php

namespace App\Http\Controllers;

use App\Actions\Account\DeleteAccount;
use App\Actions\Account\SaveAccount;
use App\Http\Requests\AccountRequest;
use App\Models\Account;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function index(Request $request): View
    {
        $accounts = $request->user()->accounts()->orderBy('archived')->orderBy('name')->get();

        return view('accounts.index', ['accounts' => $accounts]);
    }

    public function create(): View
    {
        return view('accounts.form', ['account' => new Account(['type' => 'bank', 'icon' => 'landmark', 'color' => config('money.colors')[7], 'opening_balance' => 0])]);
    }

    public function store(AccountRequest $request, SaveAccount $action): RedirectResponse
    {
        $action->handle($request->user(), $request->accountData());

        return redirect()->route('accounts.index');
    }

    public function edit(Account $account): View
    {
        $this->authorize('manage', $account);

        return view('accounts.form', ['account' => $account]);
    }

    public function update(AccountRequest $request, Account $account, SaveAccount $action): RedirectResponse
    {
        $this->authorize('manage', $account);
        $action->handle($request->user(), $request->accountData(), $account);

        return redirect()->route('accounts.index');
    }

    public function destroy(Account $account, DeleteAccount $action): RedirectResponse
    {
        $this->authorize('manage', $account);
        $action->handle($account);

        return redirect()->route('accounts.index');
    }
}
