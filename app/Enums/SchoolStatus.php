<?php

namespace App\Enums;

enum SchoolStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Trial = 'trial';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Inactive => 'Inactive',
            self::Trial => 'Trial',
            self::Suspended => 'Suspended',
        };
    }
}
