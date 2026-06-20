<?php

namespace App\Policies;

use App\Models\Teacher;
use App\Models\User;

class TeacherPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('teachers.view');
    }

    public function view(User $user, Teacher $teacher): bool
    {
        if (! $user->can('teachers.view')) {
            return false;
        }

        return $user->isSuperAdmin() || $user->school_id === $teacher->school_id;
    }

    public function create(User $user): bool
    {
        return $user->can('teachers.create');
    }

    public function update(User $user, Teacher $teacher): bool
    {
        if (! $user->can('teachers.edit')) {
            return false;
        }

        return $user->isSuperAdmin() || $user->school_id === $teacher->school_id;
    }

    public function delete(User $user, Teacher $teacher): bool
    {
        if (! $user->can('teachers.delete')) {
            return false;
        }

        return $user->isSuperAdmin() || $user->school_id === $teacher->school_id;
    }
}
