<?php

namespace App\Models;

use App\Enums\CollaborationStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Collaboration extends Model
{
    use HasFactory, HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => CollaborationStatus::class,
            'payment_due_at' => 'datetime', 'submitted_at' => 'datetime',
            'auto_confirm_at' => 'datetime', 'completed_at' => 'datetime',
        ];
    }

    public function project() { return $this->belongsTo(Project::class); }
    public function application() { return $this->belongsTo(Application::class); }
    public function talentProfile() { return $this->belongsTo(TalentProfile::class); }
    public function submissions() { return $this->hasMany(Submission::class)->orderBy('round'); }
    public function payment() { return $this->hasOne(Payment::class)->latestOfMany(); }
    public function payments() { return $this->hasMany(Payment::class); }
    public function payout() { return $this->hasOne(Payout::class); }
    public function review() { return $this->hasOne(Review::class); }
    public function issueReports() { return $this->hasMany(IssueReport::class); }

    /** Benar bila pekerjaan/revisi masih aktif melewati batas pengerjaan proyek. */
    public function isOverdue(): bool
    {
        return $this->project?->deadline !== null
            && $this->project->deadline->lt(today())
            && in_array($this->status, [CollaborationStatus::Active, CollaborationStatus::RevisionRequested], true);
    }

    /** Jumlah hari keterlambatan sejak batas pengerjaan proyek. */
    public function overdueDays(): int
    {
        if (! $this->project?->deadline || ! $this->project->deadline->lt(today())) {
            return 0;
        }

        return (int) $this->project->deadline->startOfDay()->diffInDays(today());
    }
}
