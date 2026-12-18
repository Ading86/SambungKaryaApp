<?php

namespace App\Policies;

use App\Models\Application;
use App\Models\User;

class ApplicationPolicy
{
    /** Hanya pemilik proyek yang boleh shortlist / terima / tolak. */
    public function decide(User $u, Application $a): bool
    {
        return $u->isUmkm() && $u->umkmProfile?->id === $a->project->umkm_profile_id;
    }

    public function withdraw(User $u, Application $a): bool
    {
        return $u->isTalent() && $u->talentProfile?->id === $a->talent_profile_id;
    }
}
