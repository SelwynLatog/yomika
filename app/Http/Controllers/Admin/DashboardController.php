<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\StatsService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(StatsService $statsService): View
    {
        $stats = $statsService->adminStats();

        return view('admin.dashboard', compact('stats'));
    }
}
