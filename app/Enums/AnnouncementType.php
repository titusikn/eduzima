<?php

namespace App\Enums;

enum AnnouncementType: string
{
    case Broadcast = 'broadcast';
    case Pta = 'pta';
    case Event = 'event';

    public function label(): string
    {
        return match ($this) {
            self::Broadcast => 'Broadcast',
            self::Pta => 'PTA announcement',
            self::Event => 'Event notification',
        };
    }
}
