<?php

namespace App\Http\Controllers;

use App\Actions\Household\CreateHousehold;
use App\Actions\Household\JoinHousehold;
use App\Models\Household;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HouseholdController extends Controller
{
    // The household always comes from the authenticated user's membership, never from the client.
    public function index(Request $request): View
    {
        $household = $request->user()->household();

        return $household
            ? view('household.show', ['household' => $household->load('users')])
            : view('household.start');
    }

    public function show(Household $household): RedirectResponse
    {
        $this->authorize('view', $household);

        return redirect()->route('household.index');
    }

    public function store(Request $request, CreateHousehold $action): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100']]);
        $action->handle($request->user(), $data['name']);

        return redirect()->route('household.index');
    }

    public function update(Request $request, Household $household): RedirectResponse
    {
        $this->authorize('manage', $household);
        $household->update($request->validate(['name' => ['required', 'string', 'max:100']]));

        return back()->with('status', __('Family group renamed.'));
    }

    public function join(Request $request, JoinHousehold $action): RedirectResponse
    {
        $data = $request->validate(['invite_code' => ['required', 'string', 'max:20']]);
        $action->handle($request->user(), $data['invite_code']);

        return redirect()->route('household.index');
    }

    public function regenerateCode(Household $household): RedirectResponse
    {
        $this->authorize('manage', $household);
        $household->update(['invite_code' => Household::newInviteCode()]);

        return redirect()->route('household.index');
    }

    public function removeMember(Household $household, User $user): RedirectResponse
    {
        $this->authorize('removeMember', [$household, $user]);
        $household->users()->detach($user);

        return redirect()->route('household.index');
    }

    public function leave(Request $request, Household $household): RedirectResponse
    {
        $this->authorize('leave', $household);
        $household->users()->detach($request->user());

        return redirect()->route('household.index');
    }

    public function destroy(Household $household): RedirectResponse
    {
        $this->authorize('delete', $household);
        $household->delete();

        return redirect()->route('household.index');
    }
}
