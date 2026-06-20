<?php

namespace App\Enums;

enum StudentStatus: string
{
    case Active = 'active';
    case PendingApproval = 'pending_approval';
    case Suspended = 'suspended';
    case Transferred = 'transferred';
    case Graduated = 'graduated';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::PendingApproval => 'Pending Approval',
            self::Suspended => 'Suspended',
            self::Transferred => 'Transferred',
            self::Graduated => 'Graduated',
            self::Archived => 'Archived',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Active => 'emerald',
            self::PendingApproval => 'amber',
            self::Suspended => 'rose',
            self::Transferred => 'blue',
            self::Graduated => 'indigo',
            self::Archived => 'slate',
        };
    }
}
