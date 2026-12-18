<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IssueReport extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = ['id'];

    public function collaboration() { return $this->belongsTo(Collaboration::class); }
    public function reporter() { return $this->belongsTo(User::class, 'reporter_id'); }
    public function handler() { return $this->belongsTo(User::class, 'handled_by'); }

    /**
     * Kembalikan identitas lengkap pelapor serta pihak terkait dalam kolaborasi
     * (jika UMKM melapor maka pihak terkait otomatis Talenta Kreatif, dan sebaliknya).
     */
    public function parties(): array
    {
        $reporter = $this->reporter;
        $collab = $this->collaboration;
        $project = $collab?->project;
        $umkmProfile = $project?->umkmProfile;
        $talentProfile = $collab?->talentProfile;

        $reporterIsUmkm = $reporter?->isUmkm() ?? false;
        $reporterPhone = $reporterIsUmkm ? $reporter?->umkmProfile?->phone : $reporter?->talentProfile?->phone;
        $projectTitle = $project?->title ?? 'proyek SambungKarya';

        $reporterName = $reporter?->displayName() ?? '-';
        $reporterParty = [
            'role' => $reporterIsUmkm ? 'UMKM' : 'Talenta Kreatif',
            'name' => $reporterName,
            'account_name' => $reporter?->name ?? '-',
            'email' => $reporter?->email ?? '-',
            'phone' => $reporterPhone,
            'wa_url' => whatsapp_url($reporterPhone, 'Halo '.$reporterName.', kami dari tim SambungKarya ingin berkoordinasi terkait laporan kendala pada proyek "'.$projectTitle.'".'),
            'url' => $reporter
                ? route($reporterIsUmkm ? 'admin.umkm.show' : 'admin.creators.show', $reporter->id)
                : null,
            'is_umkm' => $reporterIsUmkm,
        ];

        if ($reporterIsUmkm) {
            $targetUser = $talentProfile?->user;
            $targetName = $talentProfile?->display_name ?? $targetUser?->name ?? '-';
            $targetPhone = $talentProfile?->phone;
            $counterparty = [
                'role' => 'Talenta Kreatif',
                'name' => $targetName,
                'account_name' => $targetUser?->name ?? '-',
                'email' => $targetUser?->email ?? '-',
                'phone' => $targetPhone,
                'wa_url' => whatsapp_url($targetPhone, 'Halo '.$targetName.', kami dari tim SambungKarya ingin mengonfirmasi kendala kolaborasi pada proyek "'.$projectTitle.'".'),
                'subtitle' => $talentProfile?->category?->name,
                'url' => $targetUser ? route('admin.creators.show', $targetUser->id) : null,
                'public_url' => $talentProfile?->username ? route('talent.public', $talentProfile->username) : null,
            ];
        } else {
            $targetUser = $umkmProfile?->user;
            $targetName = $umkmProfile?->business_name ?? $targetUser?->name ?? '-';
            $targetPhone = $umkmProfile?->phone;
            $counterparty = [
                'role' => 'UMKM',
                'name' => $targetName,
                'account_name' => $targetUser?->name ?? '-',
                'email' => $targetUser?->email ?? '-',
                'phone' => $targetPhone,
                'wa_url' => whatsapp_url($targetPhone, 'Halo '.$targetName.', kami dari tim SambungKarya ingin mengonfirmasi kendala kolaborasi pada proyek "'.$projectTitle.'".'),
                'subtitle' => $umkmProfile?->businessType?->name,
                'url' => $targetUser ? route('admin.umkm.show', $targetUser->id) : null,
                'public_url' => null,
            ];
        }

        return [
            'reporter' => $reporterParty,
            'counterparty' => $counterparty,
        ];
    }

    /** Ringkasan bukti objektif kolaborasi untuk membantu Super Admin memutus lanjut atau refund. */
    public function evidence(): array
    {
        $c = $this->collaboration;
        $submissions = $c?->submissions?->count() ?? 0;
        $overdue = $c?->isOverdue() ?? false;
        $overdueDays = $c?->overdueDays() ?? 0;

        return [
            'submissions_count' => $submissions,
            'revision_count' => (int) ($c?->revision_count ?? 0),
            'is_overdue' => $overdue,
            'overdue_days' => $overdueDays,
            'deadline' => $c?->project?->deadline,
            'collab_status' => $c?->status?->label() ?? '-',
            'has_paid_payment' => $c?->payment?->status === \App\Enums\PaymentStatus::Paid,
            'is_refunded' => $c?->payment?->status === \App\Enums\PaymentStatus::Refunded,
        ];
    }
}
