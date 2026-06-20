<?php

namespace App\Portal\Support;

class PortalGradeScale
{
    public static function letter(float $percentage): string
    {
        return match (true) {
            $percentage >= 75 => 'A',
            $percentage >= 65 => 'B',
            $percentage >= 55 => 'C',
            $percentage >= 45 => 'D',
            $percentage >= 40 => 'E',
            default => 'F',
        };
    }

    public static function label(string $grade): string
    {
        return match ($grade) {
            'A' => 'Excellent',
            'B' => 'Very Good',
            'C' => 'Good',
            'D' => 'Fair',
            'E' => 'Pass',
            default => 'Fail',
        };
    }
}
