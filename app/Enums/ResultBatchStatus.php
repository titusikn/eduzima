<?php

namespace App\Enums;

enum ResultBatchStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Published = 'published';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Submitted => 'Submitted (awaiting approval)',
            self::Approved => 'Approved',
            self::Published => 'Published',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'slate',
            self::Submitted => 'amber',
            self::Approved => 'blue',
            self::Published => 'emerald',
        };
    }

    public function canEditScores(): bool
    {
        return $this === self::Draft || $this === self::Submitted;
    }
}
