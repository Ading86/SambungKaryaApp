<?php

namespace App\Http\Controllers\Talent;

use App\Http\Controllers\Controller;
use App\Http\Requests\Talent\ApplyRequest;
use App\Models\Application;
use App\Models\Project;
use App\Services\ApplicationService;
use App\Services\ProfileCompletenessService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class ProjectController extends Controller
{
    public function show(Project $project, ProfileCompletenessService $completeness)
    {
        abort_unless(! $project->is_hidden && $project->status->value !== 'draft', 404);

        $talent = auth()->user()->talentProfile;
        $project->load(['category', 'region', 'attachments', 'umkmProfile.region', 'umkmProfile.businessType']);

        return view('talent.project', [
            'project' => $project,
            'talent' => $talent,
            'check' => $completeness->check($talent, auth()->user()),
            'myApplication' => Application::where('project_id', $project->id)->where('talent_profile_id', $talent->id)->first(),
            'split' => Money::split($project->budget_per_talent),
            'portfolio' => $talent->portfolioItems()->with('media')->get(),
            'categoryMismatch' => $talent->category_id !== $project->category_id,
        ]);
    }

    public function apply(ApplyRequest $request, Project $project, ApplicationService $service): RedirectResponse
    {
        try {
            $service->apply($request->user()->talentProfile, $project, $request->validated('message'), $request->validated('portfolio_item_ids'));
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return redirect()->route('talent.projects.show', $project)->with('success', 'Lamaran terkirim. Kami kabari saat UMKM memutuskan.');
    }
}
