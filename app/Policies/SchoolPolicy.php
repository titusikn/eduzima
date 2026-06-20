<?php

namespace App\Policies;

use App\Models\School;
use App\Models\User;

class SchoolPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, School $school): bool
    {
        return $user->isSuperAdmin()
            || ($user->hasRole('school-admin') && $user->school_id === $school->id);
    }

    public function manageSettings(User $user, School $school): bool
    {
        return $user->isSuperAdmin()
            || ($user->hasRole('school-admin') && $user->school_id === $school->id);
    }
}
