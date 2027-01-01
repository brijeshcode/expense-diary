<?php

namespace App\Http\Controllers;

use App\Actions\Dashboard\BuildSummary;
use App\Actions\Dashboard\DailySpend;
use App\Actions\Dashboard\PeriodSpend;
use App\Support\Period;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SummaryController extends Controller
{
    // The household comes from membership, never from the URL.
    public function index(Request $request, BuildSummary $summary): View|RedirectResponse
    {
        $scope = $request->query('scope') === 'family' ? 'family' : 'personal';
        $inHousehold = (bool) $request->user()->household();
        if ($scope === 'family' && ! $inHousehold) {
            return redirect()->route('household.index');
        }
        $period = Period::fromQuery($request->query());

        $bars = PeriodSpend::range($request->query('bars'));
        $heat = DailySpend::range($request->query('heat'));

        return view('summary.index', $summary->handle($request->user(), $scope, $period, $bars, $heat) + ['scope' => $scope, 'period' => $period, 'inHousehold' => $inHousehold, 'barsRange' => $bars, 'heat' => $heat]);
    }
}
