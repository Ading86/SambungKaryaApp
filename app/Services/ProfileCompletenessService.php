<?php

namespace App\Services;

use App\Models\TalentProfile;
use App\Models\User;

/** Syarat minimal melamar: nama tampilan, kategori, bio, wilayah, ≥1 portofolio (+ verifikasi bila diwajibkan). */
class ProfileCompletenessService
{
    /** @return array{percent:int, missing:array<int,array{key:string,label:string,route:string}>, can_apply:bool} */
    public function check(TalentProfile $p, User $user): array
    {
        $checks = [
            ['display_name', 'nama tampilan', filled($p->display_name), 'talent.profile'],
            ['category', 'kategori utama', (bool) $p->category_id, 'talent.profile'],
            ['bio', 'bio singkat', filled($p->bio), 'talent.profile'],
            ['region', 'wilayah', (bool) $p->region_id, 'talent.profile'],
            ['phone', 'nomor WhatsApp', filled($p->phone), 'talent.profile'],
            ['portfolio', 'minimal 1 karya portofolio', $p->portfolioItems()->exists(), 'talent.portfolio'],
        ];

        $missing = collect($checks)->reject(fn ($c) => $c[2])
            ->map(fn ($c) => ['key' => $c[0], 'label' => $c[1], 'route' => $c[3]])->values()->all();

        $needsVerification = \App\Models\Setting::bool('require_verification', true) && ! $user->isVerified();
        if ($needsVerification) {
            $missing[] = ['key' => 'verification', 'label' => 'verifikasi akun oleh admin', 'route' => 'talent.profile'];
        }

        $total = count($checks);
        $filled = $total - count(array_filter($checks, fn ($c) => ! $c[2]));

        return [
            'percent' => (int) round($filled / $total * 100),
            'missing' => $missing,
            'can_apply' => $missing === [],
        ];
    }
}
