<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /** Respons selalu sama: tidak membocorkan apakah email terdaftar. Throttle lewat broker Laravel + route. */
    public function store(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email', 'max:190']]);

        try {
            Password::sendResetLink($request->only('email'));
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Gagal mengirim email reset kata sandi. Periksa konfigurasi SMTP Gmail Anda.');
        }

        return back()->with('status', 'Jika email tersebut terdaftar, kami sudah mengirim tautan untuk membuat kata sandi baru. Silakan cek kotak masuk atau folder spam Anda.');
    }
}
