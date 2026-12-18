<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class AccountController extends Controller
{
    public function edit(Request $request)
    {
        $u = $request->user();

        return view('account.edit', ['user' => $u, 'layout' => $u->isAdmin() ? 'admin' : ($u->isUmkm() ? 'umkm' : 'public')]);
    }

    /** Akun Google-only dapat membuat password tanpa password lama. */
    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();
        $rules = ['password' => ['required', 'confirmed', Password::min(8)]];
        if ($user->hasPassword()) {
            $rules['current_password'] = ['required', 'current_password'];
        }
        $data = $request->validate($rules, ['current_password.current_password' => 'Kata sandi saat ini salah.'], ['password' => 'kata sandi baru', 'current_password' => 'kata sandi saat ini']);
        $user->forceFill(['password' => $data['password']])->save();

        return back()->with('success', $user->wasChanged('password') ? 'Kata sandi diperbarui.' : 'Kata sandi diperbarui.');
    }

    public function updatePreferences(Request $request): RedirectResponse
    {
        $request->user()->forceFill(['notify_email' => $request->boolean('notify_email')])->save();

        return back()->with('success', 'Preferensi notifikasi tersimpan.');
    }
}
