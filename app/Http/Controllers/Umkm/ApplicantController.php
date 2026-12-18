<?php

namespace App\Http\Controllers\Umkm;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Project;
use App\Services\ApplicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ApplicantController extends Controller
{
    public function __construct(private ApplicationService $service) {}

    /** Menu "Pelamar": daftar proyek beserta jumlah pelamar. */
    public function index(Request $request)
    {
        $projects = $request->user()->umkmProfile->projects()
            ->whereHas('applications')
            ->with([
                'category',
                'applications' => fn ($q) => $q->where('status', ApplicationStatus::Submitted->value)
                    ->with('talentProfile')
                    ->latest(),
            ])
            ->withCount(['applications as new_applicants' => fn ($q) => $q->where('status', ApplicationStatus::Submitted->value), 'applications as total_applicants'])
            ->latest()->get();

        return view('umkm.applicants.index', ['projects' => $projects]);
    }

    public function forProject(Request $request, Project $project)
    {
        Gate::authorize('manageApplicants', $project);
        $tab = $request->query('tab', 'semua');
        $statuses = ['baru' => 'submitted', 'dipertimbangkan' => 'shortlisted', 'diterima' => 'accepted', 'ditolak' => 'rejected'];

        $apps = $this->loadApplications($project)
            ->when(isset($statuses[$tab]), fn ($q) => $q->where('status', $statuses[$tab]))
            ->where('status', '!=', ApplicationStatus::Withdrawn->value)->latest()->get();

        return view('umkm.applicants.project', [
            'project' => $project->load('category'), 'apps' => $apps, 'tab' => $tab,
            'counts' => $project->applications()->selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    /** Bandingkan maksimal 3 pelamar berdampingan. */
    public function compare(Request $request, Project $project)
    {
        Gate::authorize('manageApplicants', $project);
        $ids = collect($request->query('ids', []))->map(fn ($i) => (string) $i)->filter()->unique()->take(3)->all();
        $apps = $this->loadApplications($project)->whereIn('id', $ids)->get();

        if ($apps->count() < 2) {
            return redirect()->route('umkm.projects.applicants', $project)->with('warning', 'Pilih 2 atau 3 pelamar untuk dibandingkan.');
        }

        return view('umkm.applicants.compare', ['project' => $project, 'apps' => $apps]);
    }

    public function shortlist(Request $request, Application $application): RedirectResponse
    {
        Gate::authorize('decide', $application);

        return $this->run(fn () => $this->service->shortlist($application, $request->user()), 'Pelamar masuk daftar pertimbangan.');
    }

    public function reject(Request $request, Application $application): RedirectResponse
    {
        Gate::authorize('decide', $application);

        return $this->run(fn () => $this->service->reject($application, $request->user()), 'Pelamar ditolak.');
    }

    public function accept(Request $request, Application $application): RedirectResponse
    {
        Gate::authorize('decide', $application);

        try {
            $this->service->accept($application, $request->user());
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        return redirect()->route('umkm.projects.applicants', $application->project)
            ->with('success', 'Talenta dipilih. Selanjutnya, lakukan pembayaran agar pekerjaan bisa dimulai.');
    }

    private function run(\Closure $fn, string $ok): RedirectResponse
    {
        try {
            $fn();
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        return back()->with('success', $ok);
    }

    private function loadApplications(Project $project)
    {
        return $project->applications()->with([
            'talentProfile' => fn ($q) => $q->withAvg(['reviewsReceived as avg_rating' => fn ($r) => $r->where('is_hidden', false)], 'rating')
                ->withCount(['reviewsReceived as reviews_count' => fn ($r) => $r->where('is_hidden', false)]),
            'talentProfile.user', 'talentProfile.category', 'talentProfile.region',
            'portfolioItems.media', 'collaboration',
        ]);
    }
}
