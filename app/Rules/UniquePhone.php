<?php

namespace App\Rules;

use App\Models\TalentProfile;
use App\Models\UmkmProfile;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Memastikan nomor telepon / WhatsApp belum dipakai oleh akun UMKM maupun Kreator lain. */
class UniquePhone implements ValidationRule
{
    public function __construct(private int|string|null $ignoreUserId = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $needle = normalize_phone_key((string) $value);
        if ($needle === null) {
            return;
        }

        $existsInUmkm = UmkmProfile::query()
            ->whereNotNull('phone')
            ->whereHas('user')
            ->when($this->ignoreUserId, fn ($q, $id) => $q->where('user_id', '!=', $id))
            ->pluck('phone')
            ->contains(fn ($p) => normalize_phone_key($p) === $needle);

        if ($existsInUmkm) {
            $fail('Nomor telepon / WhatsApp ini sudah terdaftar di akun lain. Gunakan nomor lain.');

            return;
        }

        $existsInTalent = TalentProfile::query()
            ->whereNotNull('phone')
            ->whereHas('user')
            ->when($this->ignoreUserId, fn ($q, $id) => $q->where('user_id', '!=', $id))
            ->pluck('phone')
            ->contains(fn ($p) => normalize_phone_key($p) === $needle);

        if ($existsInTalent) {
            $fail('Nomor telepon / WhatsApp ini sudah terdaftar di akun lain. Gunakan nomor lain.');
        }
    }
}
