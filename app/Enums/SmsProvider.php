<?php

namespace App\Enums;

enum SmsProvider: string
{
    case Log = 'log';
    case Twilio = 'twilio';
    case Termii = 'termii';

    public function label(): string
    {
        return match ($this) {
            self::Log => 'Log only (dev)',
            self::Twilio => 'Twilio',
            self::Termii => 'Termii',
        };
    }
}
