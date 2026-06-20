<?php

namespace App\Enums;

enum PlatformStudentFilter: string
{
    case All = 'all';
    case InSchool = 'in_school';
    case Graduated = 'graduated';

    public function label(): string
    {
        return match ($this) {
            self::All => 'All students',
            self::InSchool => 'Still in school',
            self::Graduated => 'Graduated',
        };
    }
}
