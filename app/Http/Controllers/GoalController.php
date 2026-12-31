<?php

namespace App\Http\Controllers;

use App\Actions\Goal\AddContribution;
use App\Actions\Goal\ListGoals;
use App\Actions\Goal\SaveGoal;
use App\Models\Goal;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class GoalController extends Controller
{
    public function index(Request $request, ListGoals $list): View|RedirectResponse
    {
        $scope = $this->scope($request);
        if (! $request->user()->holderFor($scope)) {
            return redirect()->route('household.index');
        }

        return view('goals.index', [
            'scope' => $scope,
            'goals' => $list->handle($request->user(), $scope),
            'archived' => $list->handle($request->user(), $scope, true),
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        $scope = $this->scope($request);
        if (! $request->user()->holderFor($scope)) {
            return redirect()->route('household.index');
        }

        return view('goals.form', ['goal' => new Goal(['icon' => 'piggy-bank', 'color' => config('money.colors')[0]]), 'scope' => $scope]);
    }

    public function store(Request $request, SaveGoal $action): RedirectResponse
    {
        $scope = $this->scope($request);
        $goal = $action->handle($request->user(), $scope, $this->data($request));

        return redirect()->route('goals.show', $goal)->with('status', 'Goal saved.');
    }

    public function show(Goal $goal): View
    {
        $this->authorize('manage', $goal);
        $saved = $goal->savedTotal();

        return view('goals.show', [
            'goal' => $goal, 'scope' => $goal->isFamily() ? 'family' : 'personal',
            'saved' => $saved, 'bp' => Goal::progressBp($saved, $goal->target_amount),
            'perMonth' => Goal::neededPerMonth($saved, $goal->target_amount, $goal->target_date),
            'contributions' => $goal->contributions()->with('adder')->orderByDesc('date')->orderByDesc('id')->get(),
        ]);
    }

    public function edit(Goal $goal): View
    {
        $this->authorize('manage', $goal);

        return view('goals.form', ['goal' => $goal, 'scope' => $goal->isFamily() ? 'family' : 'personal']);
    }

    public function update(Request $request, Goal $goal, SaveGoal $action): RedirectResponse
    {
        $this->authorize('manage', $goal);
        $action->handle($request->user(), $goal->isFamily() ? 'family' : 'personal', $this->data($request), $goal);

        return redirect()->route('goals.show', $goal)->with('status', 'Goal saved.');
    }

    public function destroy(Goal $goal): RedirectResponse
    {
        $this->authorize('manage', $goal);
        $scope = $goal->isFamily() ? 'family' : 'personal';
        $goal->delete();

        return redirect()->route('goals.index', ['scope' => $scope])->with('status', 'Goal deleted.');
    }

    public function contribute(Request $request, Goal $goal, AddContribution $action): RedirectResponse
    {
        $this->authorize('manage', $goal);
        $request->validate(['date' => ['required', 'date'], 'note' => ['nullable', 'string', 'max:255'], 'kind' => ['required', 'in:add,withdraw']]);
        $amount = Money::tryParse((string) $request->input('amount')) ?: throw ValidationException::withMessages(['amount' => 'Enter an amount greater than zero, e.g. 500']);
        $action->handle($request->user(), $goal, $request->input('kind') === 'withdraw' ? -$amount : $amount, $request->input('date'), $request->input('note'));

        return redirect()->route('goals.show', $goal)->with('status', 'Saved.');
    }

    private function data(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'target_date' => ['nullable', 'date'],
            'icon' => ['required', 'in:'.implode(',', config('money.icons'))],
            'color' => ['required', 'in:'.implode(',', config('money.colors'))],
            'archived' => ['nullable', 'boolean'],
        ]);
        $target = Money::tryParse((string) $request->input('target_amount')) ?: throw ValidationException::withMessages(['target_amount' => 'Enter a target greater than zero, e.g. 50000']);

        return $data + ['target_amount' => $target];
    }

    private function scope(Request $request): string
    {
        return $request->input('scope', $request->query('scope')) === 'family' ? 'family' : 'personal';
    }
}
