<?php

namespace App\Portal\Policies;

use App\Portal\Enums\PortalPermission;
use App\Portal\Models\PortalCommunityPost;
use App\Portal\Models\PortalUser;
use App\Portal\Policies\Concerns\ChecksPortalPermission;

class PortalCommunityPostPolicy
{
    use ChecksPortalPermission;

    public function viewAny(PortalUser $user): bool
    {
        return $this->allows($user, PortalPermission::ParticipateCommunity)
            || $this->allows($user, PortalPermission::ModerateCommunity);
    }

    public function view(PortalUser $user, PortalCommunityPost $post): bool
    {
        return $this->viewAny($user);
    }

    public function create(PortalUser $user): bool
    {
        return $this->allows($user, PortalPermission::ParticipateCommunity)
            && $user->isCommunityActive();
    }

    public function update(PortalUser $user, PortalCommunityPost $post): bool
    {
        if ($this->allows($user, PortalPermission::ModerateCommunity)) {
            return true;
        }

        return $post->user_id === $user->id && $this->create($user);
    }

    public function delete(PortalUser $user, PortalCommunityPost $post): bool
    {
        return $this->allows($user, PortalPermission::ModerateCommunity)
            || ($post->user_id === $user->id && $this->create($user));
    }

    public function moderate(PortalUser $user): bool
    {
        return $this->allows($user, PortalPermission::ModerateCommunity);
    }
}
