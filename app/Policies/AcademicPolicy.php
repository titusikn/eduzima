<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AcademicPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('academic.view');
    }

    public function create(User $user): bool
    {
        return $user->can('academic.manage');
    }

    public function update(User $user, Model $model): bool
    {
        if (! $user->can('academic.manage')) {
            return false;
        }

        return $user->isSuperAdmin() || $user->school_id === $model->school_id;
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->update($user, $model);
    }
}
