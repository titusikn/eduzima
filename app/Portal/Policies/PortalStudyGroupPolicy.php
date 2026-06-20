<?php

namespace App\Portal\Policies;

use App\Portal\Enums\PortalPermission;
use App\Portal\Models\PortalStudyGroup;
use App\Portal\Models\PortalUser;
use App\Portal\Policies\Concerns\ChecksPortalPermission;

class PortalStudyGroupPolicy
{
    use ChecksPortalPermission;

    public function viewAny(PortalUser $user): bool
    {
        return $this->allows($user, PortalPermission::JoinGroups)
            || $this->allows($user, PortalPermission::ManageStudyGroups);
    }

    public function view(PortalUser $user, PortalStudyGroup $group): bool
    {
        return $this->viewAny($user);
    }

    public function create(PortalUser $user): bool
    {
        return $this->allows($user, PortalPermission::JoinGroups) && $user->isCommunityActive();
    }

    public function update(PortalUser $user, PortalStudyGroup $group): bool
    {
        return $this->allows($user, PortalPermission::ManageStudyGroups)
            || $group->owner_id === $user->id;
    }

    public function delete(PortalUser $user, PortalStudyGroup $group): bool
    {
        return $this->allows($user, PortalPermission::ManageStudyGroups)
            || $group->owner_id === $user->id;
    }
}
