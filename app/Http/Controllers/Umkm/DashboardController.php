<?php

namespace App\Http\Controllers\Umkm;

use App\Enums\ApplicationStatus;
use App\Enums\CollaborationStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProjectStatus;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Collaboration;
use App\Models\Payment;
use App\Models\Review;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $profile = $user->umkmProfile;
        abort_unless($profile, 403);

        // UMKM yang profil bisnis/koordinatnya belum lengkap atau sedang ditolak wajib masuk ke Profil Bisnis
        if (! $profile->isComplete() || $user->isRejected()) {
            return redirect()->route('umkm.profile');
        }

        $collabs = Collaboration::whereHas('project', fn ($q) => $q->where('umkm_profile_id', $profile->id));

        $actions = [
            'applicants' => Application::whereHas('project', fn ($q) => $q->where('umkm_profile_id', $profile->id))
                ->where('status', ApplicationStatus::Submitted->value)->count(),
            'to_confirm' => (clone $collabs)->where('status', CollaborationStatus::Submitted->value)->count(),
            'to_pay' => (clone $collabs)->where('status', CollaborationStatus::AwaitingPayment->value)->count(),
        ];

        $active = $profile->projects()->whereIn('status', [ProjectStatus::Published->value, ProjectStatus::InProgress->value])
            ->withCount([
                'applications as applicants_count' => fn ($q) => $q->where('status', ApplicationStatus::Submitted->value),
                'collaborations as total_collabs',
                'collaborations as done_collabs' => fn ($q) => $q->where('status', CollaborationStatus::Completed->value),
            ])->with('category')->latest()->limit(5)->get();

        return view('umkm.dashboard', [
            'profile' => $profile,
            'actions' => $actions,
            'active' => $active,
            'numbers' => [
                'running' => $profile->projects()->where('status', ProjectStatus::InProgress->value)->count(),
                'paid' => (int) Payment::where('status', PaymentStatus::Paid->value)
                    ->whereHas('collaboration.project', fn ($q) => $q->where('umkm_profile_id', $profile->id))->sum('gross_amount'),
                'rating' => null,
            ],
        ]);
    }
}
