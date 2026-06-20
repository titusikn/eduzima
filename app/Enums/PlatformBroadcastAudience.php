<?php

namespace App\Enums;

enum PlatformBroadcastAudience: string
{
    case All = 'all';
    case Students = 'students';
    case Teachers = 'teachers';
    case Accountants = 'accountants';
    case Admins = 'admins';

    public function label(): string
    {
        return match ($this) {
            self::All => 'Everyone on the platform',
            self::Students => 'Students',
            self::Teachers => 'Teachers',
            self::Accountants => 'Accountants',
            self::Admins => 'School admins',
        };
    }

    public function usesStudentFilter(): bool
    {
        return $this === self::Students;
    }

    public function usesStaffFilter(): bool
    {
        return in_array($this, [self::Teachers, self::Accountants, self::Admins], true);
    }
}
