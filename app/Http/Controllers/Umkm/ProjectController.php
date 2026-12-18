<?php

namespace App\Http\Controllers\Umkm;

use App\Enums\ApplicationStatus;
use App\Enums\ProjectStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Umkm\ProjectRequest;
use App\Models\Category;
use App\Models\Project;
use App\Models\Region;
use App\Models\Setting;
use App\Services\ProjectService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ProjectController extends Controller
{
    public function __construct(private ProjectService $service) {}

    public function index(Request $request)
    {
        $profile = $request->user()->umkmProfile;
        $status = $request->query('status');

        $projects = $profile->projects()->with('category')
            ->withCount(['applications as new_applicants' => fn ($q) => $q->where('status', ApplicationStatus::Submitted->value)])
            ->when($status && ProjectStatus::tryFrom($status), fn ($q) => $q->where('status', $status))
            ->latest()->paginate(10)->withQueryString();

        return view('umkm.projects.index', ['projects' => $projects, 'status' => $status]);
    }

    public function create(Request $request)
    {
        return view('umkm.projects.form', $this->formData(new Project([
            'talent_needed' => 1, 'budget_per_talent' => 100000, 'work_mode' => 'remote',
            'region_id' => $request->user()->umkmProfile->region_id,
        ])));
    }

    public function store(ProjectRequest $request): RedirectResponse
    {
        $profile = $request->user()->umkmProfile;
        $project = $this->service->create($profile, $request->validated(), $request->file('attachments', []));

        if ($request->input('action') === 'publish') {
            try {
                $this->service->publish($project, $request->user());

                return redirect()->route('umkm.projects.show', $project)->with('success', 'Proyek berhasil diterbitkan. Kreator sudah bisa melamar.');
            } catch (ValidationException $e) {
                return redirect()->route('umkm.projects.show', $project)->with('warning', $e->errors()['akun'][0] ?? 'Proyek disimpan sebagai draf.');
            }
        }

        return redirect()->route('umkm.projects.show', $project)->with('success', 'Draf proyek tersimpan.');
    }

    public function show(Project $project)
    {
        Gate::authorize('view', $project);
        $project->load(['category', 'region', 'attachments'])
            ->loadCount(['applications as new_applicants' => fn ($q) => $q->where('status', ApplicationStatus::Submitted->value), 'applications as total_applicants']);

        return view('umkm.projects.show', ['project' => $project]);
    }

    public function edit(Project $project)
    {
        Gate::authorize('update', $project);

        return view('umkm.projects.form', $this->formData($project));
    }

    public function update(ProjectRequest $request, Project $project): RedirectResponse
    {
        Gate::authorize('update', $project);
        $this->service->update($project, $request->validated(), $request->file('attachments', []));

        if ($request->input('action') === 'publish' && Gate::allows('publish', $project)) {
            try {
                $this->service->publish($project, $request->user());
            } catch (ValidationException $e) {
                return redirect()->route('umkm.projects.show', $project)->with('warning', $e->errors()['akun'][0] ?? 'Perubahan tersimpan.');
            }
        }

        return redirect()->route('umkm.projects.show', $project)->with('success', 'Perubahan proyek tersimpan.');
    }

    public function publish(Request $request, Project $project): RedirectResponse
    {
        Gate::authorize('publish', $project);
        try {
            $this->service->publish($project, $request->user());
        } catch (ValidationException $e) {
            return back()->with('warning', $e->errors()['akun'][0] ?? 'Proyek belum bisa diterbitkan.');
        }

        return back()->with('success', 'Proyek diterbitkan.');
    }

    public function close(Request $request, Project $project): RedirectResponse
    {
        Gate::authorize('close', $project);
        $this->service->closeRecruitment($project, $request->user());

        return back()->with('success', $project->accepted_count > 0 ? 'Rekrutmen ditutup. Proyek mulai dikerjakan.' : 'Proyek ditutup.');
    }

    public function destroy(Project $project): RedirectResponse
    {
        Gate::authorize('delete', $project);
        $project->delete(); // soft delete

        return redirect()->route('umkm.projects.index')->with('success', 'Proyek dihapus.');
    }

    private function formData(Project $project): array
    {
        return [
            'project' => $project,
            'categories' => Category::active()->orderBy('id')->get(),
            'regions' => Region::umkmArea()->orderBy('name')->get(),
            'limits' => [
                'min' => Setting::int('min_budget_per_talent', 50000),
                'max' => Setting::int('max_budget_per_talent', 1000000),
                'step' => Setting::int('budget_step', 5000),
            ],
            'locked' => $project->exists && $project->isBudgetLocked(),
        ];
    }
}
