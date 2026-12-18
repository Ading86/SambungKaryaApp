<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\EmailOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VerifyEmailOtpController extends Controller
{
    public function __invoke(Request $request, EmailOtpService $otpService): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->intended($user->homeUrl());
        }

        $data = $request->validate([
            'otp' => ['required', 'digits:6'],
        ], [
            'otp.required' => 'Masukkan kode OTP 6 digit.',
            'otp.digits' => 'Kode OTP harus terdiri dari tepat 6 digit angka.',
        ]);

        $result = $otpService->verify($user, $data['otp']);

        if (! $result['ok']) {
            return back()
                ->withErrors(['otp' => $result['message']])
                ->with('error', $result['message']);
        }

        return redirect()
            ->intended($user->homeUrl())
            ->with('success', 'Email berhasil diverifikasi! Selamat datang di SambungKarya.');
    }
}
