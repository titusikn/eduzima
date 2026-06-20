<?php

namespace App\Portal\Enums;

enum PortalProductType: string
{
    case MockExam = 'mock_exam';
    case JambPast = 'jamb_past';
    case PostUtmePast = 'post_utme_past';
    case ScholarshipPast = 'scholarship_past';
    case NecoPast = 'neco_past';
    case WaecPast = 'waec_past';
    case CommunityPremium = 'community_premium';
    case StudyGroupsPremium = 'study_groups_premium';

    public function label(): string
    {
        return config("cbt_portal.modules.{$this->value}.label")
            ?? str($this->value)->replace('_', ' ')->title()->toString();
    }

    public function pastExamType(): ?PortalExamType
    {
        return match ($this) {
            self::JambPast => PortalExamType::Jamb,
            self::PostUtmePast => PortalExamType::PostUtme,
            self::ScholarshipPast => PortalExamType::Scholarship,
            self::NecoPast => PortalExamType::Neco,
            self::WaecPast => PortalExamType::Waec,
            default => null,
        };
    }

    public function isPastQuestionsProduct(): bool
    {
        return $this->pastExamType() !== null;
    }

    /** @return list<self> */
    public static function pastQuestionProducts(): array
    {
        return [
            self::JambPast,
            self::PostUtmePast,
            self::ScholarshipPast,
            self::NecoPast,
            self::WaecPast,
        ];
    }
}
