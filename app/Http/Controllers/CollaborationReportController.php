<?php

namespace App\Http\Controllers;

use App\Models\Collaboration;
use App\Services\CollaborationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** "Laporkan masalah": dipakai UMKM maupun talenta; masuk antrean moderasi Super Admin. */
class CollaborationReportController extends Controller
{
    public function __invoke(Request $request, Collaboration $collaboration, CollaborationService $service): RedirectResponse
    {
        Gate::authorize('report', $collaboration);
        $data = $request->validate(['reason' => ['required', 'string', 'max:120'], 'detail' => ['nullable', 'string', 'max:2000']], [], ['reason' => 'judul masalah', 'detail' => 'detail']);
        $service->reportIssue($collaboration, $request->user(), $data['reason'], $data['detail'] ?? null);

        return back()->with('success', 'Laporan diterima. Admin akan menindaklanjuti. Dana ditahan selama laporan ditangani.');
    }
}
