<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProjectStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Project;
use App\Services\ProjectService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $projects = Project::with(['category', 'umkmProfile'])->withCount('applications')
            ->when($q !== '', fn ($w) => $w->where('title', 'like', "%$q%")->orWhereHas('umkmProfile', fn ($p) => $p->where('business_name', 'like', "%$q%")))
            ->when(ProjectStatus::tryFrom((string) $request->query('status')), fn ($w, $s) => $w->where('status', $s->value))
            ->when($request->query('kategori'), fn ($w, $v) => $w->where('category_id', $v))
            ->latest()->paginate(12)->withQueryString();

        return view('admin.projects.index', ['projects' => $projects, 'categories' => Category::orderBy('id')->get()]);
    }

    public function show(Project $project)
    {
        $project->load(['category', 'region', 'umkmProfile.user', 'attachments', 'applications.talentProfile', 'collaborations.talentProfile']);

        return view('admin.projects.show', ['project' => $project]);
    }

    public function toggleHidden(Project $project): RedirectResponse
    {
        $project->forceFill(['is_hidden' => ! $project->is_hidden])->save();
        ActivityLog::record($project->is_hidden ? 'project.hidden' : 'project.unhidden', $project, auth()->id());

        return back()->with('success', $project->is_hidden ? 'Proyek disembunyikan dari publik.' : 'Proyek ditampilkan kembali.');
    }

    /** Tutup paksa: dibuka -> ditutup; draf/berjalan -> dibatalkan. */
    public function forceClose(Project $project, ProjectService $service): RedirectResponse
    {
        $to = $project->status === ProjectStatus::Published ? ProjectStatus::Closed : ProjectStatus::Cancelled;
        if (! $project->status->canTransitionTo($to)) {
            return back()->with('error', 'Proyek ini sudah final dan tidak bisa ditutup.');
        }
        $service->move($project, $to, auth()->user(), [], ['forced' => true]);

        return back()->with('success', 'Proyek ditutup paksa.');
    }
}
