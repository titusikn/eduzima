<?php

namespace App\Services;

use App\Enums\RoleName;
use App\Models\Student;
use App\Models\User;

class PlatformStatsService
{
    /** @return array<string, int> */
    public function userRoleCounts(): array
    {
        return [
            'students' => Student::withoutGlobalScopes()->count(),
            'teachers' => User::role(RoleName::Teacher->value)->count(),
            'accountants' => User::role(RoleName::Accountant->value)->count(),
            'school_admins' => User::role(RoleName::SchoolAdmin->value)->count(),
            'super_admins' => User::role(RoleName::SuperAdmin->value)->count(),
        ];
    }

    public function totalPlatformPeople(): int
    {
        $counts = $this->userRoleCounts();

        return $counts['students']
            + $counts['teachers']
            + $counts['accountants']
            + $counts['school_admins']
            + $counts['super_admins'];
    }
}
