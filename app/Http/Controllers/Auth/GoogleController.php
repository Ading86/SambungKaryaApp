<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\BusinessType;
use App\Models\Region;
use App\Models\TalentProfile;
use App\Models\UmkmProfile;
use App\Models\User;
use App\Rules\UniquePhone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    /** Socialite memakai parameter `state` bawaan (OAuth 2.0). Redirect URI di config/services.php. */
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        try {
            $g = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('login')->withErrors(['email' => 'Masuk dengan Google belum berhasil. Silakan coba lagi.']);
        }

        // 1) already linked Google accounts are authenticated by their stable provider ID.
        $user = User::where('google_id', $g->getId())->first();

        if (! $user) {
            $emailVerified = ($g->getRaw()['email_verified'] ?? $g->getRaw()['verified_email'] ?? false) === true;
            if (! $g->getEmail() || ! $emailVerified) {
                return redirect()->route('login')->withErrors(['email' => 'Pastikan akun Google memiliki alamat email terverifikasi, lalu coba lagi.']);
            }

            // 2) only a verified email may be linked to an existing account.
            $user = User::where('email', $g->getEmail())->first();
            if ($user) {
                $user->forceFill(['google_id' => $g->getId(), 'email_verified_at' => $user->email_verified_at ?? now()])->save();
            }
        }

        if ($user) {
            if ($user->isSuspended()) {
                return redirect()->route('login')->withErrors(['email' => 'Akun Anda sedang dinonaktifkan.']);
            }
            Auth::login($user, true);
            $request->session()->regenerate();

            return redirect()->intended($user->homeUrl());
        }

        // 3) pengguna baru -> pilih peran dulu
        $request->session()->put('google_pending', [
            'id' => $g->getId(), 'name' => $g->getName(), 'email' => $g->getEmail(),
        ]);

        return redirect()->route('auth.role');
    }

    public function chooseRole(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('google_pending')) {
            return redirect()->route('login');
        }

        return view('auth.choose-role', [
            'googleName' => (string) $request->session()->get('google_pending.name', ''),
            'umkmRegions' => Region::umkmArea()->orderBy('name')->get(),
            'businessTypes' => BusinessType::orderBy('id')->get(),
        ]);
    }

    public function storeRole(Request $request): RedirectResponse
    {
        $pending = $request->session()->get('google_pending');
        abort_unless($pending, 419);

        $data = $request->validate([
            'role' => ['required', Rule::in(['umkm', 'talent'])],
            'name' => ['required', 'string', 'max:120'],
            'business_name' => ['required_if:role,umkm', 'nullable', 'string', 'max:150'],
            'business_type_id' => ['required_if:role,umkm', 'nullable', 'exists:business_types,id'],
            'region_id' => ['required_if:role,umkm', 'nullable', Rule::exists('regions', 'id')->where('is_umkm_area', true)],
            'phone' => ['required_if:role,umkm', 'nullable', 'string', 'min:9', 'max:13', 'regex:/^[0-9]+$/', new UniquePhone()],
        ], [
            'phone.regex' => 'Nomor telepon / WhatsApp hanya boleh berisi angka.',
            'phone.max' => 'Nomor telepon / WhatsApp maksimal 13 digit.',
        ], [
            'name' => 'nama lengkap',
            'business_name' => 'nama usaha',
            'business_type_id' => 'jenis usaha',
            'region_id' => 'wilayah',
            'phone' => 'nomor telepon / WhatsApp',
        ]);

        if (User::where('email', $pending['email'])->exists()) {
            return redirect()->route('login')->withErrors(['email' => 'Email sudah terdaftar. Silakan masuk.']);
        }

        $user = DB::transaction(function () use ($pending, $data) {
            $fullName = trim((string) $data['name']);
            $user = new User(['name' => $fullName, 'email' => $pending['email'], 'google_id' => $pending['id']]);
            $user->forceFill([
                'role' => UserRole::from($data['role']), 'status' => UserStatus::Pending, 'email_verified_at' => now(),
            ])->save();

            if ($data['role'] === 'umkm') {
                UmkmProfile::create([
                    'user_id' => $user->id, 'business_name' => $data['business_name'],
                    'business_type_id' => $data['business_type_id'], 'region_id' => $data['region_id'],
                    'phone' => trim((string) $data['phone']),
                ]);
            } else {
                $base = Str::slug($fullName) ?: 'kreator';
                $username = $base;
                while (TalentProfile::where('username', $username)->exists()) {
                    $username = $base.'-'.random_int(100, 9999);
                }
                TalentProfile::create(['user_id' => $user->id, 'display_name' => $fullName, 'username' => $username]);
            }

            return $user;
        });

        $request->session()->forget('google_pending');
        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect($user->homeUrl());
    }
}
