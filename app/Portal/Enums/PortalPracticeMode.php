<?php

namespace App\Portal\Enums;

enum PortalPracticeMode: string
{
    case Free = 'free';
    case Timed = 'timed';

    public function label(): string
    {
        return match ($this) {
            self::Free => 'Free practice',
            self::Timed => 'Timed practice',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Free => 'Practice freely with instant answers and explanations.',
            self::Timed => 'Simulate real JAMB — timer, scoring, and ranking.',
        };
    }
}
