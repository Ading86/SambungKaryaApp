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
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(Request $request): View
    {
        return view('auth.register', [
            'role' => in_array($request->query('peran'), ['umkm', 'talent'], true) ? $request->query('peran') : 'umkm',
            'umkmRegions' => Region::umkmArea()->orderBy('name')->get(),
            'businessTypes' => BusinessType::orderBy('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', Rule::in(['umkm', 'talent'])],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            // khusus UMKM: wilayah hanya Kota/Kab. Bogor (is_umkm_area) & nomor telepon/WA wajib
            'business_name' => ['required_if:role,umkm', 'nullable', 'string', 'max:150'],
            'business_type_id' => ['required_if:role,umkm', 'nullable', 'exists:business_types,id'],
            'region_id' => ['required_if:role,umkm', 'nullable', Rule::exists('regions', 'id')->where('is_umkm_area', true)->where('is_active', true)],
            'phone' => ['required_if:role,umkm', 'nullable', 'string', 'min:9', 'max:13', 'regex:/^[0-9]+$/', new UniquePhone()],
        ], [
            'phone.regex' => 'Nomor telepon / WhatsApp hanya boleh berisi angka.',
            'phone.max' => 'Nomor telepon / WhatsApp maksimal 13 digit.',
        ], [
            'name' => 'nama', 'email' => 'email', 'password' => 'kata sandi',
            'business_name' => 'nama usaha', 'business_type_id' => 'jenis usaha', 'region_id' => 'wilayah', 'phone' => 'nomor telepon / WhatsApp',
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = new User(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
            $user->forceFill(['role' => UserRole::from($data['role']), 'status' => UserStatus::Pending])->save();

            if ($data['role'] === 'umkm') {
                UmkmProfile::create([
                    'user_id' => $user->id, 'business_name' => $data['business_name'],
                    'business_type_id' => $data['business_type_id'], 'region_id' => $data['region_id'],
                    'phone' => trim((string) $data['phone']),
                ]);
            } else {
                TalentProfile::create([
                    'user_id' => $user->id, 'display_name' => $data['name'],
                    'username' => $this->uniqueUsername($data['name']),
                ]);
            }

            return $user;
        });

        event(new Registered($user));
        Auth::login($user);

        if (session()->has('warning')) {
            return redirect()->route('verification.notice');
        }

        return redirect()->route('verification.notice')
            ->with('success', 'Akun berhasil dibuat! Kami telah mengirim kode OTP 6 digit ke email Anda.');
    }

    private function uniqueUsername(string $name): string
    {
        $base = Str::slug($name) ?: 'kreator';
        $username = $base;
        while (TalentProfile::where('username', $username)->exists()) {
            $username = $base.'-'.random_int(100, 9999);
        }

        return $username;
    }
}
