<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Enums\UserStatus;
use App\Enums\WorkMode;
use App\Models\BusinessType;
use App\Models\Category;
use App\Models\Project;
use App\Models\Region;
use App\Models\Setting;
use App\Models\TalentProfile;
use Illuminate\Http\Request;

class PublicPagesController extends Controller
{
    public function projects(Request $request)
    {
        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', 'exists:categories,slug'],
            'wilayah' => ['nullable', 'exists:regions,slug'],
            'mode' => ['nullable', 'in:remote,onsite,hybrid'],
        ]);

        $projects = Project::browsable()
            ->with(['category', 'umkmProfile.region', 'umkmProfile.businessType'])
            ->when($f['q'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('title', 'like', "%{$v}%")->orWhere('description', 'like', "%{$v}%")))
            ->when($f['kategori'] ?? null, fn ($q, $v) => $q->whereHas('category', fn ($c) => $c->where('slug', $v)))
            ->when($f['wilayah'] ?? null, fn ($q, $v) => $q->whereHas('region', fn ($r) => $r->where('slug', $v)))
            ->when($f['mode'] ?? null, fn ($q, $v) => $q->where('work_mode', WorkMode::from($v)->value))
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString();

        return view('public.projects', [
            'projects' => $projects,
            'categories' => Category::active()->orderBy('id')->get(),
            'regions' => Region::umkmArea()->orderBy('name')->get(),
            'filters' => $f,
            'totalOpen' => Project::browsable()->count(),
        ]);
    }

    public function projectDetail(Project $project)
    {
        abort_if($project->status !== ProjectStatus::Published || $project->is_hidden, 404);

        $project->load(['category', 'region', 'umkmProfile.region', 'umkmProfile.businessType', 'umkmProfile.user', 'attachments']);
        $project->loadCount('applications');

        $related = Project::browsable()
            ->where('id', '!=', $project->id)
            ->where('category_id', $project->category_id)
            ->with(['category', 'umkmProfile.region'])
            ->latest('published_at')
            ->limit(3)
            ->get();

        return view('public.project-detail', [
            'project' => $project,
            'related' => $related,
            'maxRevisions' => Setting::int('max_revisions', 2),
        ]);
    }

    public function creators(Request $request)
    {
        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', 'exists:categories,slug'],
            'wilayah' => ['nullable', 'exists:regions,slug'],
        ]);

        $talents = TalentProfile::query()
            ->whereNotNull('category_id')
            ->whereHas('user', fn ($u) => $u->where('status', '!=', UserStatus::Suspended->value))
            ->with(['category', 'region', 'user', 'portfolioItems.media'])
            ->withCount('portfolioItems')
            ->withAvg(['reviewsReceived as avg_rating' => fn ($r) => $r->where('is_hidden', false)], 'rating')
            ->withCount(['reviewsReceived as reviews_count' => fn ($r) => $r->where('is_hidden', false)])
            ->when($f['q'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('display_name', 'like', "%{$v}%")->orWhere('tagline', 'like', "%{$v}%")->orWhere('bio', 'like', "%{$v}%")))
            ->when($f['kategori'] ?? null, fn ($q, $v) => $q->whereHas('category', fn ($c) => $c->where('slug', $v)))
            ->when($f['wilayah'] ?? null, fn ($q, $v) => $q->whereHas('region', fn ($r) => $r->where('slug', $v)))
            ->orderByDesc('avg_rating')
            ->orderByDesc('portfolio_items_count')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('public.creators', [
            'talents' => $talents,
            'categories' => Category::active()->orderBy('id')->get(),
            'regions' => Region::active()->orderBy('name')->get(),
            'filters' => $f,
        ]);
    }

    public function categories()
    {
        return view('public.categories', [
            'categories' => Category::active()
                ->withCount(['talentProfiles', 'projects' => fn ($p) => $p->browsable()])
                ->orderBy('id')
                ->get(),
            'businessTypes' => BusinessType::orderBy('id')->get(),
            'umkmAreas' => Region::umkmArea()->orderBy('name')->get(),
            'creatorAreas' => Region::active()->where('is_umkm_area', false)->orderBy('name')->get(),
            'minBudget' => Setting::int('min_budget_per_talent', 50000),
            'maxBudget' => Setting::int('max_budget_per_talent', 1000000),
        ]);
    }

    public function howItWorks()
    {
        return view('public.how-it-works', [
            'feePercent' => Setting::int('platform_fee_percent', 5),
            'maxRevisions' => Setting::int('max_revisions', 2),
            'autoConfirmDays' => Setting::int('auto_confirm_days', 5),
            'paymentDueHours' => Setting::int('payment_due_hours', 48),
            'minBudget' => Setting::int('min_budget_per_talent', 50000),
            'maxBudget' => Setting::int('max_budget_per_talent', 1000000),
        ]);
    }
}
