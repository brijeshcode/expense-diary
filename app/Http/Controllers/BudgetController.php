<?php

namespace App\Http\Controllers;

use App\Actions\Budget\SaveBudget;
use App\Models\Category;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BudgetController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $scope = $this->scope($request);
        $holder = $request->user()->holderFor($scope);
        if (! $holder) {
            return redirect()->route('household.index');
        }

        return view('budgets.index', [
            'scope' => $scope,
            'holder' => $holder,
            'overall' => $holder->monthly_budget === null ? '' : Money::toInput($holder->monthly_budget),
            'categories' => $holder->categories()->where('type', 'expense')->with('budget')->orderBy('name')->get(),
        ]);
    }

    // Blank clears the overall budget.
    public function saveOverall(Request $request, SaveBudget $action): RedirectResponse
    {
        $scope = $this->scope($request);
        $action->overall($request->user(), $scope, $this->amount($request, 'amount'));

        return redirect()->route('budgets.index', ['scope' => $scope])->with('status', 'Budget saved.');
    }

    // Blank clears the category budget.
    public function saveCategory(Request $request, SaveBudget $action): RedirectResponse
    {
        $scope = $this->scope($request);
        $request->validate(['category_id' => ['required', 'integer']]);
        $category = Category::find($request->integer('category_id'))
            ?? throw ValidationException::withMessages(['category_id' => 'Pick one of your expense categories.']);
        $action->category($request->user(), $scope, $category, $this->amount($request, 'amount'));

        return redirect()->route('budgets.index', ['scope' => $scope])->with('status', 'Budget saved.');
    }

    private function scope(Request $request): string
    {
        return $request->input('scope', $request->query('scope')) === 'family' ? 'family' : 'personal';
    }

    private function amount(Request $request, string $field): ?int
    {
        $raw = trim((string) $request->input($field));
        if ($raw === '') {
            return null;
        }

        return Money::tryParse($raw) ?: throw ValidationException::withMessages([$field => 'Enter an amount greater than zero, e.g. 25000']);
    }
}
