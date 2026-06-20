<?php

namespace App\Portal\Enums;

enum PortalStudyGroupMemberRole: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Member = 'member';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::Admin => 'Admin',
            self::Member => 'Member',
        };
    }

    public function canManage(): bool
    {
        return in_array($this, [self::Owner, self::Admin], true);
    }
}
