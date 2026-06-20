<?php

namespace App\Portal\Enums;

enum PortalUserRole: string
{
    case SuperAdmin = 'super_admin';
    case CbtAdministrator = 'cbt_administrator';
    case StudentSupport = 'student_support';
    case Student = 'student';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::CbtAdministrator => 'CBT Administrator',
            self::StudentSupport => 'Student Support',
            self::Student => 'Student',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Full access to all portal features and platform settings.',
            self::CbtAdministrator => 'Manage exams, content, payments, groups, and community moderation.',
            self::StudentSupport => 'Review payments, moderate community content, and preview the student experience.',
            self::Student => 'Purchase access, take exams, view results, join groups, and use the community.',
        };
    }

    public function isStaff(): bool
    {
        return in_array($this, [self::SuperAdmin, self::CbtAdministrator, self::StudentSupport], true);
    }

    public function isFullAdmin(): bool
    {
        return in_array($this, [self::SuperAdmin, self::CbtAdministrator], true);
    }

    public function isStudentSupport(): bool
    {
        return $this === self::StudentSupport;
    }

    public function isStudent(): bool
    {
        return $this === self::Student;
    }
}
