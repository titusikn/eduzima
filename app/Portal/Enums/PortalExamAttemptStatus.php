<?php

namespace App\Portal\Enums;

enum PortalExamAttemptStatus: string
{
    case InProgress = 'in_progress';
    case Submitted = 'submitted';
    case Expired = 'expired';
    case Flagged = 'flagged';

    public function label(): string
    {
        return match ($this) {
            self::InProgress => 'In progress',
            self::Submitted => 'Submitted',
            self::Expired => 'Expired',
            self::Flagged => 'Flagged (auto-submitted)',
        };
    }

    public function isOpen(): bool
    {
        return $this === self::InProgress;
    }
}
