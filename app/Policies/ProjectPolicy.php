<?php

namespace App\Policies;

use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\ProjectAttachment;
use App\Models\User;

class ProjectPolicy
{
    private function owns(User $u, Project $p): bool
    {
        return $u->isUmkm() && $u->umkmProfile && $u->umkmProfile->id === $p->umkm_profile_id;
    }

    public function view(User $u, Project $p): bool { return $u->isAdmin() || $this->owns($u, $p); }

    public function update(User $u, Project $p): bool
    {
        return $this->owns($u, $p) && in_array($p->status, [ProjectStatus::Draft, ProjectStatus::Published], true);
    }

    public function publish(User $u, Project $p): bool { return $this->owns($u, $p) && $p->status === ProjectStatus::Draft; }

    public function close(User $u, Project $p): bool { return $this->owns($u, $p) && $p->status === ProjectStatus::Published; }

    public function delete(User $u, Project $p): bool
    {
        return $this->owns($u, $p) && $p->accepted_count === 0
            && in_array($p->status, [ProjectStatus::Draft, ProjectStatus::Published, ProjectStatus::Closed, ProjectStatus::Cancelled], true);
    }

    public function manageApplicants(User $u, Project $p): bool { return $this->owns($u, $p); }

    public function viewAttachment(User $u, Project $p, ProjectAttachment $a): bool
    {

        return $u->isAdmin() || $this->owns($u, $p) || ($u->isTalent() && $p->status !== ProjectStatus::Draft && ! $p->is_hidden);
    }
}
