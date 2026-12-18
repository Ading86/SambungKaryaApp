<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\EmailOtp;
use App\Models\User;
use App\Notifications\VerifyEmailOtpNotification;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class EmailOtpService
{
    public const OTP_LENGTH = 6;
    public const EXPIRES_MINUTES = 5;
    public const MAX_ATTEMPTS = 5;
    public const RESEND_COOLDOWN_SECONDS = 60;

    /**
     * Buat kode OTP 6 digit baru (disimpan dalam bentuk hash) dan kirim ke email pengguna.
     *
     * @return array{ok:bool, reason?:string, retry_after?:int, mail_sent?:bool, otp?:EmailOtp}
     */
    public function issueAndSend(User $user, bool $enforceCooldown = true): array
    {
        $result = DB::transaction(function () use ($user, $enforceCooldown) {
            User::whereKey($user->id)->lockForUpdate()->first();

            $latest = EmailOtp::where('user_id', $user->id)
                ->latest('id')
                ->first();

            if ($enforceCooldown && $latest && $latest->last_sent_at) {
                $elapsed = (int) $latest->last_sent_at->diffInSeconds(now(), false);
                if ($elapsed >= 0 && $elapsed < self::RESEND_COOLDOWN_SECONDS) {
                    return [
                        'ok' => false,
                        'reason' => 'cooldown',
                        'retry_after' => self::RESEND_COOLDOWN_SECONDS - $elapsed,
                    ];
                }
            }

            // Nonaktifkan seluruh OTP sebelumnya yang belum terpakai (hanya kode terbaru yang sah).
            EmailOtp::where('user_id', $user->id)
                ->whereNull('used_at')
                ->update(['used_at' => now()]);

            $plainCode = str_pad((string) random_int(0, 999999), self::OTP_LENGTH, '0', STR_PAD_LEFT);

            $otp = EmailOtp::create([
                'user_id' => $user->id,
                'code_hash' => Hash::make($plainCode),
                'expires_at' => now()->addMinutes(self::EXPIRES_MINUTES),
                'attempts' => 0,
                'last_sent_at' => now(),
            ]);

            return [
                'ok' => true,
                'plain' => $plainCode,
                'otp' => $otp,
            ];
        });

        if (! $result['ok']) {
            return $result;
        }

        try {
            $user->notify(new VerifyEmailOtpNotification($result['plain'], self::EXPIRES_MINUTES));
            $mailSent = true;
        } catch (\Throwable $e) {
            report($e);
            $mailSent = false;
            if (function_exists('session') && app()->bound('session.store')) {
                session()->flash('warning', 'Kode OTP dibuat, namun pengiriman email gagal. Pastikan konfigurasi SMTP Gmail sudah benar lalu klik Kirim Ulang.');
            }
        }

        return [
            'ok' => true,
            'mail_sent' => $mailSent,
            'otp' => $result['otp'],
        ];
    }

    /** Pastikan pengguna yang belum terverifikasi punya OTP aktif saat login. */
    public function ensureActiveOtp(User $user): void
    {
        $hasActive = EmailOtp::where('user_id', $user->id)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->where('attempts', '<', self::MAX_ATTEMPTS)
            ->exists();

        if (! $hasActive) {
            $this->issueAndSend($user, enforceCooldown: true);
        }
    }

    /**
     * Verifikasi kode OTP 6 digit milik pengguna.
     *
     * @return array{ok:bool, reason?:string, message?:string, remaining_attempts?:int}
     */
    public function verify(User $user, string $code): array
    {
        if ($user->hasVerifiedEmail()) {
            return ['ok' => true];
        }

        return DB::transaction(function () use ($user, $code) {
            $otp = EmailOtp::where('user_id', $user->id)
                ->whereNull('used_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $otp) {
                return [
                    'ok' => false,
                    'reason' => 'missing',
                    'message' => 'Kode OTP tidak ditemukan atau sudah digunakan. Silakan kirim ulang kode baru.',
                ];
            }

            if ($otp->isExpired()) {
                return [
                    'ok' => false,
                    'reason' => 'expired',
                    'message' => 'Kode OTP sudah kedaluwarsa (berlaku 5 menit). Silakan kirim ulang kode OTP baru.',
                ];
            }

            if ($otp->hasExceededAttempts(self::MAX_ATTEMPTS)) {
                return [
                    'ok' => false,
                    'reason' => 'max_attempts',
                    'message' => 'Batas maksimal 5 kali percobaan telah tercapai. Silakan kirim ulang kode OTP baru.',
                    'remaining_attempts' => 0,
                ];
            }

            $otp->increment('attempts');
            $otp->refresh();

            if (! Hash::check($code, $otp->code_hash)) {
                $remaining = max(0, self::MAX_ATTEMPTS - $otp->attempts);

                if ($remaining === 0) {
                    $otp->forceFill(['used_at' => now()])->save();

                    return [
                        'ok' => false,
                        'reason' => 'max_attempts',
                        'message' => 'Kode OTP salah dan batas 5 kali percobaan telah habis. Silakan kirim ulang kode OTP baru.',
                        'remaining_attempts' => 0,
                    ];
                }

                return [
                    'ok' => false,
                    'reason' => 'mismatch',
                    'message' => "Kode OTP tidak sesuai. Sisa percobaan: {$remaining} kali.",
                    'remaining_attempts' => $remaining,
                ];
            }

            // OTP valid: tandai sudah dipakai (satu kali pakai) & verifikasi email user.
            $otp->forceFill(['used_at' => now()])->save();
            EmailOtp::where('user_id', $user->id)
                ->whereNull('used_at')
                ->update(['used_at' => now()]);

            if ($user->markEmailAsVerified()) {
                event(new Verified($user));
            }

            ActivityLog::record('email_verified_otp', $user, $user->id, meta: ['method' => '6-digit-otp']);

            return ['ok' => true];
        });
    }

    /** Status OTP terkini untuk kebutuhan countdown & UI halaman verifikasi. */
    public function statusFor(User $user): array
    {
        $latest = EmailOtp::where('user_id', $user->id)->latest('id')->first();
        $active = $latest && ! $latest->isUsed() && ! $latest->isExpired() && ! $latest->hasExceededAttempts(self::MAX_ATTEMPTS);

        $expiresIn = ($latest && ! $latest->isUsed() && $latest->expires_at->isFuture())
            ? (int) now()->diffInSeconds($latest->expires_at)
            : 0;

        $resendIn = 0;
        if ($latest && $latest->last_sent_at) {
            $elapsed = (int) $latest->last_sent_at->diffInSeconds(now(), false);
            if ($elapsed >= 0 && $elapsed < self::RESEND_COOLDOWN_SECONDS) {
                $resendIn = self::RESEND_COOLDOWN_SECONDS - $elapsed;
            }
        }

        $attempts = ($latest && ! $latest->isUsed()) ? (int) $latest->attempts : 0;

        return [
            'has_active_otp' => $active,
            'expires_in' => $expiresIn,
            'resend_available_in' => $resendIn,
            'attempts' => $attempts,
            'max_attempts' => self::MAX_ATTEMPTS,
            'remaining_attempts' => max(0, self::MAX_ATTEMPTS - $attempts),
            'is_locked' => $latest && ! $latest->isUsed() && $latest->hasExceededAttempts(self::MAX_ATTEMPTS),
        ];
    }
}
