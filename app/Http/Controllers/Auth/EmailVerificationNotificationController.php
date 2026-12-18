<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\EmailOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmailVerificationNotificationController extends Controller
{
    public function store(Request $request, EmailOtpService $otpService): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->intended($user->homeUrl());
        }

        $result = $otpService->issueAndSend($user, enforceCooldown: true);

        if (! $result['ok'] && ($result['reason'] ?? null) === 'cooldown') {
            $wait = $result['retry_after'] ?? EmailOtpService::RESEND_COOLDOWN_SECONDS;

            return back()->with('warning', "Tunggu {$wait} detik sebelum meminta kode OTP baru.");
        }

        if (! ($result['mail_sent'] ?? true)) {
            return back()->with('error', 'Gagal mengirim kode OTP ke email. Periksa pengaturan SMTP Gmail Anda.');
        }

        return back()
            ->with('status', 'otp-sent')
            ->with('success', 'Kode OTP 6 digit baru telah dikirim ke email Anda.');
    }
}
