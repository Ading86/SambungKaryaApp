<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\CollaborationStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Collaboration;
use App\Models\IssueReport;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\AppNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CollaborationService
{
    public function __construct(private PayoutService $payouts, private ProjectService $projects) {}

    public function move(Collaboration $c, CollaborationStatus $to, ?User $actor = null, array $extra = [], array $meta = []): Collaboration
    {
        $from = $c->status;
        if (! $from->canTransitionTo($to)) {
            throw ValidationException::withMessages(['collaboration' => "Status kolaborasi tidak bisa diubah dari {$from->label()} ke {$to->label()}."]);
        }
        $c->forceFill(['status' => $to] + $extra)->save();
        ActivityLog::record('collaboration.'.$to->value, $c, $actor?->id, $from->value, $to->value, $meta);

        return $c;
    }

    /** Talenta mengirim hasil: file (disk privat) dan/atau tautan + catatan. */
    public function submitWork(Collaboration $c, User $talent, ?string $note, ?UploadedFile $file, ?string $link): Collaboration
    {
        if (! $file && ! $link) {
            throw ValidationException::withMessages(['link_url' => 'Unggah berkas atau isi tautan hasil kerja.']);
        }

        return DB::transaction(function () use ($c, $talent, $note, $file, $link) {
            $round = $c->submissions()->count() + 1;
            $c->submissions()->create([
                'round' => $round, 'note' => $note, 'link_url' => $link,
                'file_path' => $file?->store('submissions/'.$c->id, 'local'),
            ]);
            $this->move($c, CollaborationStatus::Submitted, $talent, [
                'submitted_at' => now(), 'auto_confirm_at' => now()->addDays(Setting::int('auto_confirm_days', 3)),
            ], ['round' => $round]);

            $c->project->umkmProfile->user->notify(new AppNotification(
                'Hasil kerja dikirim', $c->talentProfile->display_name.' mengirim hasil untuk "'.$c->project->title.'". Mohon diperiksa.',
                route('umkm.collaborations.show', $c), 'file-check'));

            return $c;
        });
    }

    public function requestRevision(Collaboration $c, User $umkm, string $note): Collaboration
    {
        $max = Setting::int('max_revisions', 2);
        if ($c->revision_count >= $max) {
            throw ValidationException::withMessages(['note' => "Batas revisi ($max kali) sudah tercapai. Terima hasil kerja atau laporkan masalah."]);
        }

        $this->move($c, CollaborationStatus::RevisionRequested, $umkm, [
            'revision_count' => $c->revision_count + 1, 'revision_note' => $note, 'auto_confirm_at' => null,
        ], ['note' => $note]);

        $c->talentProfile->user->notify(new AppNotification(
            'Ada permintaan revisi', 'UMKM meminta revisi untuk "'.$c->project->title.'".', route('talent.jobs.show', $c), 'refresh-cw'));

        return $c;
    }

    /** Konfirmasi selesai (oleh UMKM, atau otomatis lewat scheduler dengan $actor null). */
    public function complete(Collaboration $c, ?User $actor = null): Collaboration
    {
        if ($c->issueReports()->whereIn('status', ['open', 'reviewing'])->exists()) {
            throw ValidationException::withMessages(['collaboration' => 'Ada laporan masalah yang sedang ditangani admin. Dana ditahan sampai selesai.']);
        }

        return DB::transaction(function () use ($c, $actor) {
            $this->move($c, CollaborationStatus::Completed, $actor, ['completed_at' => now(), 'auto_confirm_at' => null],
                ['auto' => $actor === null]);

            $this->payouts->createFor($c);

            $project = $c->project;
            $open = $project->collaborations()->whereNotIn('status', [CollaborationStatus::Completed->value, CollaborationStatus::Cancelled->value])->exists();
            if (! $open && $project->status === ProjectStatus::InProgress && $project->is_full) {
                $this->projects->move($project, ProjectStatus::Completed, $actor);
            }

            $c->talentProfile->user->notify(new AppNotification(
                'Pekerjaan selesai', 'Hasil "'.$project->title.'" diterima. Dana '.rupiah($c->talent_net).' masuk antrean pencairan.',
                route('talent.earnings'), 'wallet'));

            return $c;
        });
    }

    public function reportIssue(Collaboration $c, User $reporter, string $reason, ?string $detail): IssueReport
    {
        $c->loadMissing(['project.umkmProfile', 'talentProfile']);
        $report = IssueReport::create(['collaboration_id' => $c->id, 'reporter_id' => $reporter->id, 'reason' => $reason, 'detail' => $detail]);
        ActivityLog::record('issue.reported', $report, $reporter->id, null, 'open', ['collaboration_id' => $c->id]);

        $reporterLabel = $reporter->isUmkm()
            ? 'UMKM "'.$reporter->displayName().'"'
            : 'Kreator "'.$reporter->displayName().'"';
        $targetLabel = $reporter->isUmkm()
            ? 'Kreator "'.($c->talentProfile?->display_name ?? '-').'"'
            : 'UMKM "'.($c->project?->umkmProfile?->business_name ?? '-').'"';

        User::where('role', UserRole::SuperAdmin->value)->get()->each->notify(new AppNotification(
            'Laporan masalah baru',
            $reporterLabel.' melaporkan kendala terkait '.$targetLabel.' pada proyek "'.$c->project->title.'": '.$reason,
            route('admin.reviews.index', ['tab' => 'laporan']),
            'triangle-alert'
        ));

        return $report;
    }

    /**
     * Lepas slot: kolaborasi dibatalkan dan kuota proyek dibuka kembali bila masih berlaku.
     * Jika $rejectApplication true (misal refund/wanprestasi), lamaran talenta dihentikan (Rejected).
     */
    public function releaseSlot(Collaboration $c, string $reason, ?User $actor = null, bool $rejectApplication = false): void
    {
        DB::transaction(function () use ($c, $reason, $actor, $rejectApplication) {
            $this->move($c, CollaborationStatus::Cancelled, $actor, ['auto_confirm_at' => null], ['reason' => $reason]);

            $c->payments()->where('status', PaymentStatus::Pending->value)->update(['status' => PaymentStatus::Cancelled->value]);

            $app = $c->application;
            $targetAppStatus = $rejectApplication ? ApplicationStatus::Rejected : ApplicationStatus::Shortlisted;
            if ($app && $app->status->canTransitionTo($targetAppStatus)) {
                $app->forceFill([
                    'status' => $targetAppStatus,
                    'decided_at' => $rejectApplication ? now() : null,
                ])->save();
            }

            $project = $c->project;
            if ($project->accepted_count > 0) {
                $project->decrement('accepted_count');
            }
            $project->refresh();
            if ($project->status === ProjectStatus::InProgress && $project->apply_until && ! $project->apply_until->isPast()
                && ! $project->collaborations()->whereNotIn('status', ['cancelled', 'completed'])->where('id', '!=', $c->id)->exists()) {
                $this->projects->move($project, ProjectStatus::Published, $actor);
            }

            if ($rejectApplication) {
                $c->talentProfile?->user?->notify(new AppNotification(
                    'Kolaborasi dibatalkan & direfund',
                    $reason.' Kolaborasi pada "'.$project->title.'" dibatalkan oleh admin.',
                    route('talent.jobs.show', $c),
                    'triangle-alert'
                ));
                $project->umkmProfile?->user?->notify(new AppNotification(
                    'Pembayaran direfund & slot dilepas',
                    $reason.' Dana untuk "'.$project->title.'" diproses kembali ke Anda.',
                    route('umkm.collaborations.show', $c),
                    'wallet'
                ));
            } else {
                $project->umkmProfile?->user?->notify(new AppNotification(
                    'Slot talenta dilepas', $reason.' Anda bisa memilih talenta lain untuk "'.$project->title.'".',
                    route('umkm.projects.applicants', $project), 'info'));
            }
        });
    }
}
