<?php

namespace App\Portal\Enums;

enum PortalBroadcastAudience: string
{
    case AllUsers = 'all';
    case Students = 'students';
    case ActiveStudents = 'active_students';
    case Staff = 'staff';

    public function label(): string
    {
        return match ($this) {
            self::AllUsers => 'Everyone (all portal users)',
            self::Students => 'All students',
            self::ActiveStudents => 'Active students only',
            self::Staff => 'Staff & administrators',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::AllUsers => 'Every account on the portal, including staff and students.',
            self::Students => 'All student accounts regardless of status.',
            self::ActiveStudents => 'Only students whose account status is active.',
            self::Staff => 'Super Admins and CBT Administrators.',
        };
    }
}
