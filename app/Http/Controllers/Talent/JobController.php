<?php

namespace App\Http\Controllers\Talent;

use App\Enums\CollaborationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Talent\SubmitWorkRequest;
use App\Models\Collaboration;
use App\Services\CollaborationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class JobController extends Controller
{
    public function __construct(private CollaborationService $service) {}

    public function index(Request $request)
    {
        $tab = $request->query('tab', 'berjalan');
        $done = [CollaborationStatus::Completed->value, CollaborationStatus::Cancelled->value];
        $jobs = $request->user()->talentProfile->collaborations()->with(['project.category', 'project.umkmProfile'])
            ->when($tab === 'selesai', fn ($q) => $q->whereIn('status', $done), fn ($q) => $q->whereNotIn('status', $done))
            ->latest()->paginate(10)->withQueryString();

        return view('talent.jobs.index', ['jobs' => $jobs, 'tab' => $tab]);
    }

    public function show(Collaboration $collaboration)
    {
        Gate::authorize('viewTalent', $collaboration);
        $collaboration->load(['project.category', 'project.umkmProfile', 'project.attachments', 'submissions', 'payout', 'review']);

        return view('talent.jobs.show', ['c' => $collaboration, 'maxRevisions' => \App\Models\Setting::int('max_revisions', 2)]);
    }

    public function submit(SubmitWorkRequest $request, Collaboration $collaboration): RedirectResponse
    {
        Gate::authorize('submit', $collaboration);

        try {
            $this->service->submitWork($collaboration, $request->user(), $request->input('note'), $request->file('file'), $request->input('link_url'));
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return redirect()->route('talent.jobs.show', $collaboration)->with('success', 'Hasil kerja terkirim. UMKM akan memeriksanya.');
    }
}
