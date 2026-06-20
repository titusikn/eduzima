<?php

namespace App\Portal\Enums;

enum PortalExamType: string
{
    case Mock = 'mock_exam';
    case Jamb = 'jamb_past';
    case PostUtme = 'post_utme_past';
    case Scholarship = 'scholarship_past';
    case Neco = 'neco_past';
    case Waec = 'waec_past';

    public function label(): string
    {
        return match ($this) {
            self::Mock => 'Mock CBT',
            self::Jamb => 'JAMB',
            self::PostUtme => 'Post-UTME',
            self::Scholarship => 'Scholarship',
            self::Neco => 'NECO',
            self::Waec => 'WAEC',
        };
    }

    /** @return list<self> */
    public static function pastQuestionTypes(): array
    {
        return [
            self::Jamb,
            self::PostUtme,
            self::Scholarship,
            self::Neco,
            self::Waec,
        ];
    }
}
