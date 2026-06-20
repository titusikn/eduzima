<?php

namespace App\Portal\Policies;

use App\Portal\Enums\PortalPermission;
use App\Portal\Enums\PortalUserRole;
use App\Portal\Models\PortalUser;
use App\Portal\Policies\Concerns\ChecksPortalPermission;

class PortalUserPolicy
{
    use ChecksPortalPermission;

    public function viewAny(PortalUser $actor): bool
    {
        return $this->allows($actor, PortalPermission::ManageUsers);
    }

    public function view(PortalUser $actor, PortalUser $model): bool
    {
        return $this->allows($actor, PortalPermission::ManageUsers);
    }

    public function create(PortalUser $actor): bool
    {
        return $this->allows($actor, PortalPermission::ManageUsers);
    }

    public function update(PortalUser $actor, PortalUser $model): bool
    {
        if (! $this->allows($actor, PortalPermission::ManageUsers)) {
            return false;
        }

        if ($model->role === PortalUserRole::SuperAdmin && $actor->role !== PortalUserRole::SuperAdmin) {
            return false;
        }

        if ($model->role === PortalUserRole::StudentSupport && $actor->role !== PortalUserRole::SuperAdmin) {
            return false;
        }

        return true;
    }

    public function delete(PortalUser $actor, PortalUser $model): bool
    {
        if ($actor->id === $model->id) {
            return false;
        }

        return $this->update($actor, $model);
    }
}
