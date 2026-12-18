<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, HasUuids, Notifiable, SoftDeletes;

    public $incrementing = false;

    protected $keyType = 'string';

    /** role & status sengaja TIDAK mass-assignable (cegah privilege escalation). */
    protected $fillable = ['name', 'email', 'password', 'google_id', 'avatar_path'];

    protected $hidden = ['password', 'remember_token', 'google_id'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'rejected_at' => 'datetime',
            'password' => 'hashed',
            'notify_email' => 'boolean',
            'role' => UserRole::class,
            'status' => UserStatus::class,
        ];
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\ResetPasswordNotification($token));
    }

    public function sendEmailVerificationNotification(): void
    {
        app(\App\Services\EmailOtpService::class)->issueAndSend($this, enforceCooldown: false);
    }

    public function emailOtps(): HasMany
    {
        return $this->hasMany(EmailOtp::class);
    }

    public function umkmProfile(): HasOne
    {
        return $this->hasOne(UmkmProfile::class);
    }

    public function talentProfile(): HasOne
    {
        return $this->hasOne(TalentProfile::class);
    }

    public function isAdmin(): bool { return $this->role === UserRole::SuperAdmin; }
    public function isUmkm(): bool { return $this->role === UserRole::Umkm; }
    public function isTalent(): bool { return $this->role === UserRole::Talent; }
    public function isVerified(): bool { return $this->status === UserStatus::Verified; }
    public function isRejected(): bool { return $this->status === UserStatus::Rejected; }
    public function isSuspended(): bool { return $this->status === UserStatus::Suspended; }
    public function hasPassword(): bool { return $this->password !== null; }

    /** Boleh beraksi (posting/melamar) bila verifikasi tidak diwajibkan atau akun sudah terverifikasi. */
    public function canActPublicly(): bool
    {
        if ($this->isSuspended() || $this->isRejected()) {
            return false;
        }
        return ! Setting::bool('require_verification', true) || $this->isVerified();
    }

    /** Halaman tujuan setelah login sesuai role. UMKM belum terverifikasi/belum lengkap diarahkan langsung ke Profil Bisnis. */
    public function homeUrl(): string
    {
        return match ($this->role) {
            UserRole::SuperAdmin => route('admin.dashboard'),
            UserRole::Umkm => (! $this->isVerified() || ! $this->umkmProfile?->isComplete())
                ? route('umkm.profile')
                : route('umkm.dashboard'),
            default => $this->talentProfile?->onboarded_at ? route('talent.explore') : route('talent.onboarding'),
        };
    }

    public function displayName(): string
    {
        return $this->talentProfile?->display_name ?? $this->umkmProfile?->business_name ?? $this->name;
    }

    public function scopeRole($q, UserRole $role) { return $q->where('role', $role->value); }
    public function scopePending($q) { return $q->where('status', UserStatus::Pending->value); }
}
