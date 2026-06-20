<?php

namespace App\Enums;

enum GradingSystem: string
{
    case Percentage = 'percentage';
    case Gpa = 'gpa';
    case Letter = 'letter';

    public function label(): string
    {
        return match ($this) {
            self::Percentage => 'Percentage (0–100)',
            self::Gpa => 'GPA (4.0 scale)',
            self::Letter => 'Letter Grades (A–F)',
        };
    }
}
