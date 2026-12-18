<?php

namespace App\Models;

use App\Enums\ProjectStatus;
use App\Enums\WorkMode;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Project extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = ['id', 'accepted_count', 'status', 'is_hidden', 'published_at'];

    protected $attributes = [
        'status' => 'draft',
        'accepted_count' => 0,
        'is_hidden' => false,
    ];

    protected function casts(): array
    {
        return [
            'status' => ProjectStatus::class,
            'work_mode' => WorkMode::class,
            'apply_until' => 'date',
            'deadline' => 'date',
            'published_at' => 'datetime',
            'is_hidden' => 'boolean',
        ];
    }

    public function umkmProfile() { return $this->belongsTo(UmkmProfile::class); }
    public function category() { return $this->belongsTo(Category::class); }
    public function region() { return $this->belongsTo(Region::class); }
    public function attachments() { return $this->hasMany(ProjectAttachment::class); }
    public function applications() { return $this->hasMany(Application::class); }
    public function collaborations() { return $this->hasMany(Collaboration::class); }

    /** Total estimasi: selalu dihitung server dari anggaran × jumlah talenta. */
    public function getTotalBudgetAttribute(): int
    {
        return (int) $this->budget_per_talent * (int) $this->talent_needed;
    }

    public function getRemainingSlotsAttribute(): int
    {
        return max($this->talent_needed - $this->accepted_count, 0);
    }

    public function getIsFullAttribute(): bool
    {
        return $this->accepted_count >= $this->talent_needed;
    }

    /** Anggaran & jumlah talenta terkunci setelah ada talenta diterima. */
    public function isBudgetLocked(): bool
    {
        return $this->accepted_count > 0;
    }

    public function acceptsApplications(): bool
    {
        return $this->status === ProjectStatus::Published
            && ! $this->is_hidden
            && ! $this->is_full
            && ($this->apply_until === null || ! $this->apply_until->isPast());
    }

    public function scopeBrowsable($q)
    {
        return $q->where('status', ProjectStatus::Published->value)->where('is_hidden', false);
    }
}
