<?php

namespace App\Http\Controllers\Umkm;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\BusinessType;
use App\Models\Region;
use App\Models\User;
use App\Notifications\AppNotification;
use App\Rules\UniquePhone;
use App\Services\LocationLookupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user();

        return view('umkm.profile', [
            'user' => $user,
            'profile' => $user->umkmProfile,
            'types' => BusinessType::orderBy('id')->get(),
            'regions' => Region::umkmArea()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $profile = $user->umkmProfile;
        $wasRejected = $user->isRejected();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190', 'lowercase', Rule::unique('users', 'email')->ignore($user->id)],
            'business_name' => ['required', 'string', 'max:150'],
            'business_type_id' => ['required', 'exists:business_types,id'],
            'region_id' => ['required', Rule::exists('regions', 'id')->where('is_umkm_area', true)->where('is_active', true)],
            'description' => ['required', 'string', 'min:10', 'max:1500'],
            'phone' => ['required', 'string', 'min:9', 'max:13', 'regex:/^[0-9]+$/', new UniquePhone($user->id)],
            'address' => ['required', 'string', 'min:10', 'max:500'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'store_photo' => [Rule::requiredIf(! filled($profile->store_photo_path)), 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ], [
            'region_id.exists' => 'Pilih Kota Bogor atau Kabupaten Bogor.',
            'phone.regex' => 'Nomor telepon / WhatsApp hanya boleh berisi angka.',
            'phone.max' => 'Nomor telepon / WhatsApp maksimal 13 digit.',
            'latitude.required' => 'Silakan geser atau klik titik lokasi usaha Anda pada peta terlebih dahulu.',
            'longitude.required' => 'Silakan geser atau klik titik lokasi usaha Anda pada peta terlebih dahulu.',
            'store_photo.required' => 'Foto toko / tempat usaha wajib diunggah sebagai bukti lokasi.',
        ], [
            'name' => 'nama pemilik',
            'email' => 'email',
            'business_name' => 'nama usaha',
            'business_type_id' => 'jenis usaha',
            'region_id' => 'wilayah',
            'description' => 'deskripsi usaha',
            'phone' => 'nomor telepon / WhatsApp',
            'address' => 'alamat lengkap usaha',
            'latitude' => 'latitude',
            'longitude' => 'longitude',
            'logo' => 'logo usaha',
            'store_photo' => 'foto toko',
        ]);

        DB::transaction(function () use ($request, $user, $profile, $data, $wasRejected) {
            $user->fill([
                'name' => trim((string) $data['name']),
                'email' => $data['email'],
            ]);

            if ($wasRejected) {
                $user->forceFill([
                    'status' => UserStatus::Pending,
                    'rejection_reason' => null,
                    'rejected_at' => null,
                ]);
            }
            $user->save();

            $profileData = collect($data)->only([
                'business_name', 'business_type_id', 'region_id', 'description', 'phone', 'address', 'latitude', 'longitude',
            ])->all();

            if ($request->hasFile('logo')) {
                if ($profile->logo_path) {
                    Storage::disk('public')->delete($profile->logo_path);
                }
                $profileData['logo_path'] = $request->file('logo')->store('logos', 'public');
            }

            if ($request->hasFile('store_photo')) {
                if ($profile->store_photo_path) {
                    Storage::disk('public')->delete($profile->store_photo_path);
                }
                $profileData['store_photo_path'] = $request->file('store_photo')->store('store-photos', 'public');
            }

            $profile->update($profileData);
            ActivityLog::record(
                $wasRejected ? 'umkm.resubmitted' : 'umkm.profile.updated',
                $user,
                $user->id,
                $wasRejected ? UserStatus::Rejected->value : null,
                $wasRejected ? UserStatus::Pending->value : null
            );
        });

        if ($wasRejected) {
            User::where('role', UserRole::SuperAdmin->value)->get()->each->notify(new AppNotification(
                'Pengajuan ulang verifikasi UMKM',
                'UMKM "'.$data['business_name'].'" telah memperbaiki profil, lokasi peta, dan foto toko untuk ditinjau ulang.',
                route('admin.umkm.show', $user),
                'store'
            ));

            return back()->with('success', 'Profil diperbarui dan pengajuan verifikasi ulang telah dikirim ke admin.');
        }

        return back()->with('success', 'Profil data UMKM tersimpan.');
    }

    /** Bantu cari koordinat dari teks/link Google Maps maupun dari teks alamat usaha. */
    public function lookupLocation(Request $request, LocationLookupService $lookup): JsonResponse
    {
        return $lookup->handleRequest($request);
    }
}
