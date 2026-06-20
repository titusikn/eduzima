<?php

namespace App\Enums;

enum DatabaseStrategy: string
{
    case Shared = 'shared';
    case Dedicated = 'dedicated';

    public function label(): string
    {
        return match ($this) {
            self::Shared => 'Shared database',
            self::Dedicated => 'Dedicated database',
        };
    }
}
