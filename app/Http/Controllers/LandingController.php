<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\BusinessType;
use App\Models\Category;
use App\Models\Project;
use App\Models\Setting;
use App\Models\TalentProfile;
use App\Models\User;

class LandingController extends Controller
{
    public function __invoke()
    {
        return view('landing', [
            'categories' => Category::active()
                ->withCount(['talentProfiles', 'projects' => fn ($p) => $p->browsable()])
                ->orderBy('id')
                ->get(),
            'projects' => Project::browsable()->with(['category', 'umkmProfile.region'])->latest('published_at')->limit(3)->get(),
            'talents' => TalentProfile::query()->with(['category', 'region', 'user'])
                ->withAvg(['reviewsReceived as avg_rating' => fn ($q) => $q->where('is_hidden', false)], 'rating')
                ->whereNotNull('category_id')->orderByDesc('avg_rating')->limit(4)->get(),
            'stats' => [
                'umkm' => User::where('role', UserRole::Umkm->value)->count(),
                'talent' => User::where('role', UserRole::Talent->value)->count(),
                'done' => Project::where('status', ProjectStatus::Completed->value)->count(),
            ],
            'minBudget' => Setting::int('min_budget_per_talent', 50000),
            'maxBudget' => Setting::int('max_budget_per_talent', 1000000),
            'feePercent' => Setting::int('platform_fee_percent', 5),
            'maxRevisions' => Setting::int('max_revisions', 2),
        ]);
    }
}
