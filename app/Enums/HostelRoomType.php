<?php

namespace App\Enums;

enum HostelRoomType: string
{
    case Dormitory = 'dormitory';
    case Single = 'single';
    case Double = 'double';
    case Suite = 'suite';

    public function label(): string
    {
        return match ($this) {
            self::Dormitory => 'Dormitory',
            self::Single => 'Single',
            self::Double => 'Double',
            self::Suite => 'Suite',
        };
    }
}
