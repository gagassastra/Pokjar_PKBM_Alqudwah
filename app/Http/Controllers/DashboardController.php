<?php

namespace App\Http\Controllers;

use App\Services\StatsService;

class DashboardController extends Controller
{
    public function __invoke(StatsService $stats)
    {
        return view('dashboard', ['d' => $stats->dashboard()]);
    }
}