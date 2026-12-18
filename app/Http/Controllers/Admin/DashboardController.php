<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\StatsService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $stats = StatsService::for((int) $request->query('periode', 7));

        return view('admin.dashboard', [
            'days' => $stats->days(),
            'cards' => $stats->cards(),
            'trend' => $stats->trend(),
            'umkmDistribution' => $stats->umkmDistribution(),
            'talentOrigins' => $stats->talentOrigins(),
            'userRegions' => $stats->userRegionSummary(),
            'revenue' => $stats->revenue(),
            'pending' => $stats->pendingVerification(),
            'openReports' => $stats->openReports(),
            'activities' => $stats->activities(),
        ]);
    }
}
