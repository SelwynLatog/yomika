<?php

namespace App\Http\Controllers;

use App\Services\StatsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StatsController extends Controller
{
    public function index(Request $request, StatsService $statsService): View
    {
        $stats = $statsService->dashboardStats($request->user());

        return view('stats.index', compact('stats'));
    }

    public function currentYearbook(): RedirectResponse
    {
        return redirect()->route('yearbook.show', ['year' => (int) now()->year]);
    }

    public function yearbook(Request $request, int $year, StatsService $statsService): View
    {
        $safeYear = max(1990, min(2100, $year));
        $recap = $statsService->yearbook($request->user(), $safeYear);

        return view('stats.yearbook', compact('recap'));
    }
}
