<?php

namespace App\Policies;

use App\Models\ParentModel;
use App\Models\User;

class ParentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('parents.view');
    }

    public function view(User $user, ParentModel $parent): bool
    {
        if (! $user->can('parents.view')) {
            return false;
        }

        return $user->isSuperAdmin() || $user->school_id === $parent->school_id;
    }

    public function create(User $user): bool
    {
        return $user->can('parents.create');
    }

    public function update(User $user, ParentModel $parent): bool
    {
        if (! $user->can('parents.edit')) {
            return false;
        }

        return $user->isSuperAdmin() || $user->school_id === $parent->school_id;
    }

    public function delete(User $user, ParentModel $parent): bool
    {
        if (! $user->can('parents.delete')) {
            return false;
        }

        return $user->isSuperAdmin() || $user->school_id === $parent->school_id;
    }
}
