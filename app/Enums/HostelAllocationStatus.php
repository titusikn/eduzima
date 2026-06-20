<?php

namespace App\Enums;

enum HostelAllocationStatus: string
{
    case Active = 'active';
    case Vacated = 'vacated';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Vacated => 'Vacated',
        };
    }
}
