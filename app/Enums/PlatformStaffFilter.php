<?php

namespace App\Enums;

enum PlatformStaffFilter: string
{
    case All = 'all';
    case Serving = 'serving';
    case NotServing = 'not_serving';

    public function label(): string
    {
        return match ($this) {
            self::All => 'All',
            self::Serving => 'Currently serving (active)',
            self::NotServing => 'Not serving (inactive / suspended)',
        };
    }
}
