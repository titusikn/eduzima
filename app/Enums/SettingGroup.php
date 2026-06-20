<?php

namespace App\Enums;

enum SettingGroup: string
{
    case Grading = 'grading';
    case Sms = 'sms';
    case Email = 'email';
    case Currency = 'currency';
    case Landing = 'landing';
    case Finance = 'finance';

    public function label(): string
    {
        return match ($this) {
            self::Grading => 'Grading System',
            self::Sms => 'SMS Settings',
            self::Email => 'Email Settings',
            self::Currency => 'Currency',
            self::Landing => 'Landing Page',
            self::Finance => 'Finance & Payments',
        };
    }
}
