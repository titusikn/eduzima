<?php

namespace App\Policies;

use App\Enums\RoleName;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('users.view');
    }

    public function view(User $user, User $model): bool
    {
        return $user->can('users.view') && $this->sameSchoolOrSuper($user, $model);
    }

    public function create(User $user): bool
    {
        return $user->can('users.create');
    }

    public function update(User $user, User $model): bool
    {
        if ($user->id === $model->id) {
            return true;
        }

        return $user->can('users.edit') && $this->sameSchoolOrSuper($user, $model);
    }

    public function delete(User $user, User $model): bool
    {
        if ($user->id === $model->id) {
            return false;
        }

        if ($model->hasRole(RoleName::SuperAdmin->value)) {
            return false;
        }

        return $user->can('users.delete') && $this->sameSchoolOrSuper($user, $model);
    }

    public function assignRoles(User $user, User $model): bool
    {
        if ($model->hasRole(RoleName::SuperAdmin->value) && ! $user->isSuperAdmin()) {
            return false;
        }

        return $user->can('users.manage-roles') && $this->sameSchoolOrSuper($user, $model);
    }

    protected function sameSchoolOrSuper(User $user, User $model): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->school_id && $user->school_id === $model->school_id;
    }
}
