<?php

namespace App\Policies;

use App\Enums\CollaborationStatus as S;
use App\Models\Collaboration;
use App\Models\User;

class CollaborationPolicy
{
    private function isTalentOwner(User $u, Collaboration $c): bool
    {
        return $u->isTalent() && $u->talentProfile?->id === $c->talent_profile_id;
    }

    private function isUmkmOwner(User $u, Collaboration $c): bool
    {
        return $u->isUmkm() && $u->umkmProfile?->id === $c->project->umkm_profile_id;
    }

    public function viewTalent(User $u, Collaboration $c): bool { return $this->isTalentOwner($u, $c); }

    public function viewUmkm(User $u, Collaboration $c): bool { return $this->isUmkmOwner($u, $c); }

    public function submit(User $u, Collaboration $c): bool
    {
        return $this->isTalentOwner($u, $c) && in_array($c->status, [S::Active, S::RevisionRequested], true);
    }

    /** Terima hasil / minta revisi / konfirmasi selesai. */
    public function decide(User $u, Collaboration $c): bool
    {
        return $this->isUmkmOwner($u, $c) && $c->status === S::Submitted;
    }

    public function pay(User $u, Collaboration $c): bool
    {
        return $this->isUmkmOwner($u, $c) && $c->status === S::AwaitingPayment;
    }

    public function report(User $u, Collaboration $c): bool
    {
        return ($this->isUmkmOwner($u, $c) || $this->isTalentOwner($u, $c))
            && in_array($c->status, [S::Active, S::Submitted, S::RevisionRequested], true);
    }

    public function review(User $u, Collaboration $c): bool
    {
        return $this->isUmkmOwner($u, $c) && $c->status === S::Completed && ! $c->review()->exists();
    }

    public function downloadSubmission(User $u, Collaboration $c): bool
    {
        return $u->isAdmin() || $this->isTalentOwner($u, $c) || $this->isUmkmOwner($u, $c);
    }
}
