<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\CollaborationStatus;
use App\Enums\ProjectStatus;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\Collaboration;
use App\Models\Project;
use App\Models\Setting;
use App\Models\TalentProfile;
use App\Models\User;
use App\Notifications\AppNotification;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApplicationService
{
    public function __construct(private ProjectService $projects, private ProfileCompletenessService $completeness) {}

    /** Lamaran: pesan + portofolio. TIDAK ada harga. */
    public function apply(TalentProfile $talent, Project $project, string $message, array $portfolioIds): Application
    {
        $user = $talent->user;
        $check = $this->completeness->check($talent, $user);

        if (! $check['can_apply']) {
            throw ValidationException::withMessages(['profile' => 'Profil Anda belum memenuhi syarat melamar: '.implode(', ', array_column($check['missing'], 'label')).'.']);
        }
        if ($talent->category_id !== $project->category_id) {
            throw ValidationException::withMessages(['profile' => 'Proyek ini hanya untuk kategori '.$project->category->name.'.']);
        }
        if (! $project->acceptsApplications()) {
            throw ValidationException::withMessages(['profile' => 'Lamaran untuk proyek ini sudah ditutup.']);
        }
        if (Application::where('project_id', $project->id)->where('talent_profile_id', $talent->id)->exists()) {
            throw ValidationException::withMessages(['profile' => 'Anda sudah melamar proyek ini.']);
        }

        $own = $talent->portfolioItems()->whereIn('id', $portfolioIds)->pluck('id');
        if ($own->isEmpty()) {
            throw ValidationException::withMessages(['portfolio_item_ids' => 'Pilih minimal satu karya dari portofolio Anda.']);
        }

        return DB::transaction(function () use ($talent, $project, $message, $own) {
            $app = Application::create([
                'project_id' => $project->id, 'talent_profile_id' => $talent->id,
                'message' => $message, 'status' => ApplicationStatus::Submitted,
            ]);
            $app->portfolioItems()->attach($own);
            ActivityLog::record('application.submitted', $app, $talent->user_id, null, ApplicationStatus::Submitted->value);

            $project->umkmProfile->user->notify(new AppNotification(
                'Pelamar baru', $talent->display_name.' melamar proyek "'.$project->title.'".',
                route('umkm.projects.applicants', $project), 'users'));

            return $app;
        });
    }

    public function shortlist(Application $app, User $actor): Application
    {
        return $this->transition($app, ApplicationStatus::Shortlisted, $actor, 'Lamaran masuk daftar pertimbangan',
            'Lamaran Anda untuk "'.$app->project->title.'" sedang dipertimbangkan.');
    }

    public function reject(Application $app, User $actor): Application
    {
        return $this->transition($app, ApplicationStatus::Rejected, $actor, 'Lamaran ditolak',
            'Lamaran Anda untuk "'.$app->project->title.'" belum terpilih. Jangan menyerah, masih banyak proyek lain.');
    }

    /** Pilih talenta: terima lamaran + buat kolaborasi menunggu pembayaran. Fee & talent_net dibekukan di sini. */
    public function accept(Application $app, User $actor): Collaboration
    {
        return DB::transaction(function () use ($app, $actor) {
            $project = Project::whereKey($app->project_id)->lockForUpdate()->firstOrFail();
            $app = Application::whereKey($app->id)->lockForUpdate()->firstOrFail();

            if (! $app->status->canTransitionTo(ApplicationStatus::Accepted)) {
                throw ValidationException::withMessages(['application' => 'Lamaran ini tidak bisa diterima lagi.']);
            }
            if ($project->status !== ProjectStatus::Published || $project->is_full) {
                throw ValidationException::withMessages(['application' => 'Semua posisi pada proyek ini sudah terisi atau rekrutmen ditutup.']);
            }

            $from = $app->status;
            $split = Money::split($project->budget_per_talent);

            $app->forceFill(['status' => ApplicationStatus::Accepted, 'decided_at' => now()])->save();
            $project->increment('accepted_count');
            $project->refresh();

            $attrs = [
                'project_id' => $project->id, 'talent_profile_id' => $app->talent_profile_id,
                'status' => CollaborationStatus::AwaitingPayment,
                'amount' => $split['amount'], 'platform_fee' => $split['fee'], 'talent_net' => $split['net'],
                'payment_due_at' => now()->addHours(Setting::int('payment_due_hours', 48)),
            ];
            // Slot yang dilepas (tidak dibayar) dipakai ulang karena application_id unik.
            $existing = Collaboration::where('application_id', $app->id)->first();
            if ($existing) {
                $existing->forceFill($attrs)->save();
                $collab = $existing;
            } else {
                $collab = Collaboration::create($attrs + ['application_id' => $app->id]);
            }

            ActivityLog::record('application.accepted', $app, $actor->id, $from->value, ApplicationStatus::Accepted->value,
                ['collaboration_id' => $collab->id, 'amount' => $split['amount'], 'fee' => $split['fee']]);

            $app->talentProfile->user->notify(new AppNotification(
                'Lamaran diterima!', 'Selamat, Anda dipilih untuk "'.$project->title.'". Pekerjaan dimulai setelah UMKM membayar.',
                route('talent.explore'), 'circle-check'));

            if ($project->is_full) {
                $this->projects->startWork($project, $actor);
            }

            return $collab;
        });
    }

    private function transition(Application $app, ApplicationStatus $to, User $actor, string $title, string $body): Application
    {
        if (! $app->status->canTransitionTo($to)) {
            throw ValidationException::withMessages(['application' => 'Status lamaran tidak bisa diubah.']);
        }
        $from = $app->status;
        $app->forceFill(['status' => $to, 'decided_at' => $to === ApplicationStatus::Rejected ? now() : $app->decided_at,
            'shortlisted_at' => $to === ApplicationStatus::Shortlisted ? now() : $app->shortlisted_at])->save();
        ActivityLog::record('application.'.$to->value, $app, $actor->id, $from->value, $to->value);
        $app->talentProfile->user->notify(new AppNotification($title, $body, route('talent.explore'), 'info'));

        return $app;
    }
}
