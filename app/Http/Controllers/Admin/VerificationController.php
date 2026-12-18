<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Notifications\AppNotification;
use App\Notifications\CreatorWarningNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VerificationController extends Controller
{
    public function approve(User $user): RedirectResponse
    {
        abort_if($user->role === UserRole::SuperAdmin, 403);

        $from = $user->status;
        $user->forceFill([
            'status' => UserStatus::Verified,
            'rejection_reason' => null,
            'rejected_at' => null,
        ])->save();

        ActivityLog::record('user.verified', $user, auth()->id(), $from->value, UserStatus::Verified->value);
        $user->notify(new AppNotification(
            'Akun Anda telah disetujui',
            'Verifikasi akun selesai. Anda sudah bisa mulai menggunakan seluruh fitur SambungKarya.',
            $user->isUmkm() ? route('umkm.dashboard') : route('talent.explore'),
            'circle-check'
        ));

        return back()->with('success', $user->displayName().' telah disetujui.');
    }

    public function reject(Request $request, User $user): RedirectResponse
    {
        abort_if($user->role === UserRole::SuperAdmin, 403);

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [], ['reason' => 'alasan penolakan']);

        $reason = trim((string) $data['reason']);
        $from = $user->status;
        $user->forceFill([
            'status' => UserStatus::Rejected,
            'rejection_reason' => $reason,
            'rejected_at' => now(),
        ])->save();

        ActivityLog::record('user.rejected', $user, auth()->id(), $from->value, UserStatus::Rejected->value, ['reason' => $reason]);
        $user->notify(new AppNotification(
            'Pengajuan akun ditolak',
            'Alasan: '.$reason.'. Silakan perbaiki data profil Anda dan simpan ulang untuk mengajukan verifikasi kembali.',
            route($user->isUmkm() ? 'umkm.profile' : 'talent.profile'),
            'triangle-alert'
        ));

        return back()->with('success', $user->displayName().' telah ditolak dengan alasan tercatat.');
    }

    public function suspend(User $user): RedirectResponse { return $this->decide($user, UserStatus::Suspended, 'dinonaktifkan'); }

    public function activate(User $user): RedirectResponse
    {
        abort_if($user->role === UserRole::SuperAdmin, 403);

        $from = $user->status;
        $user->forceFill([
            'status' => UserStatus::Verified,
            'rejection_reason' => null,
            'rejected_at' => null,
        ])->save();
        ActivityLog::record('user.verified', $user, auth()->id(), $from->value, UserStatus::Verified->value);

        return back()->with('success', $user->displayName().' telah diaktifkan kembali.');
    }

    public function warn(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isTalent(), 403);

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:200'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            'project_title' => ['nullable', 'string', 'max:180'],
        ], [], [
            'reason' => 'alasan peringatan',
            'message' => 'isi pesan peringatan',
            'project_title' => 'proyek terkait',
        ]);

        $reason = trim((string) $data['reason']);
        $message = trim((string) $data['message']);
        $projectTitle = filled($data['project_title'] ?? null) ? trim((string) $data['project_title']) : null;

        try {
            $user->notify(new CreatorWarningNotification($reason, $message, $projectTitle));
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Gagal mengirim email peringatan ke '.$user->email.': '.$e->getMessage());
        }

        ActivityLog::record('admin.creator.warned', $user, auth()->id(), null, null, array_filter([
            'reason' => $reason,
            'message' => $message,
            'project_title' => $projectTitle,
        ]));

        return back()->with('success', 'Peringatan resmi berhasil dikirim ke email '.$user->email.'.');
    }

    private function decide(User $user, UserStatus $to, string $word): RedirectResponse
    {
        abort_if($user->role === UserRole::SuperAdmin, 403);

        $from = $user->status;
        $user->forceFill(['status' => $to])->save();
        ActivityLog::record('user.'.$to->value, $user, auth()->id(), $from->value, $to->value);

        return back()->with('success', $user->displayName().' telah '.$word.'.');
    }
}
