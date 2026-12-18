<?php

namespace App\Http\Controllers\Talent;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Application;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ApplicationController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab', 'dikirim');
        $map = ['dikirim' => 'submitted', 'dipertimbangkan' => 'shortlisted', 'diterima' => 'accepted', 'ditolak' => 'rejected'];
        $tp = $request->user()->talentProfile;

        $apps = $tp->applications()->with(['project.category', 'project.umkmProfile', 'collaboration'])
            ->where('status', $map[$tab] ?? 'submitted')->latest()->paginate(10)->withQueryString();
        $counts = $tp->applications()->selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status');

        return view('talent.applications', ['apps' => $apps, 'tab' => $tab, 'counts' => $counts, 'map' => $map]);
    }

    public function withdraw(Request $request, Application $application): RedirectResponse
    {
        Gate::authorize('withdraw', $application);
        abort_unless($application->status->canTransitionTo(ApplicationStatus::Withdrawn), 422);

        $from = $application->status;
        $application->forceFill(['status' => ApplicationStatus::Withdrawn, 'decided_at' => now()])->save();
        ActivityLog::record('application.withdrawn', $application, $request->user()->id, $from->value, 'withdrawn');

        return back()->with('success', 'Lamaran ditarik.');
    }
}
