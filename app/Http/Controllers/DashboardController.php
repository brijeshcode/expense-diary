<?php

namespace App\Http\Controllers;

use App\Actions\Dashboard\BuildDashboard;
use App\Actions\Dashboard\CategorySpend;
use App\Actions\Dashboard\PeriodSpend;
use App\Models\Category;
use App\Support\Period;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function personal(Request $request, BuildDashboard $dashboard): View
    {
        return $this->show($request, $dashboard, 'personal');
    }

    // The household comes from membership, never from the URL.
    public function family(Request $request, BuildDashboard $dashboard): View|RedirectResponse
    {
        return $this->show($request, $dashboard, 'family');
    }

    // Full "Top Spend Areas" list.
    public function areas(Request $request, BuildDashboard $dashboard): View|RedirectResponse
    {
        $scope = $this->scope($request);
        if ($scope === 'family' && ! $request->user()->household()) {
            return redirect()->route('household.index');
        }
        $month = $this->month($request);

        return view('dashboard.areas', $dashboard->handle($request->user(), $scope, $month) + ['scope' => $scope, 'month' => $month]);
    }

    // The category decides the scope; the policy decides access.
    public function category(Request $request, Category $category, CategorySpend $action): View
    {
        $this->authorize('manage', $category);
        $period = Period::fromQuery($request->query());
        $bars = PeriodSpend::range($request->query('bars'));

        return view('dashboard.category', $action->handle($request->user(), $category, $period, $bars) + ['category' => $category, 'period' => $period, 'barsRange' => $bars]);
    }

    private function show(Request $request, BuildDashboard $dashboard, string $scope): View|RedirectResponse
    {
        $household = $request->user()->household();
        if ($scope === 'family' && ! $household) {
            return redirect()->route('household.index');
        }
        $month = $this->month($request);

        $bars = PeriodSpend::range($request->query('bars'));

        return view('dashboard.show', $dashboard->handle($request->user(), $scope, $month, $bars) + [
            'scope' => $scope, 'month' => $month, 'barsRange' => $bars, 'household' => $scope === 'family' ? $household : null, 'hasHousehold' => (bool) $household,
        ]);
    }

    private function scope(Request $request): string
    {
        return $request->query('scope') === 'family' ? 'family' : 'personal';
    }
}
