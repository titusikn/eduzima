<?php

namespace App\Portal\Enums;

enum PortalCommunityPostCategory: string
{
    case Question = 'question';
    case Idea = 'idea';
    case StudyTip = 'study_tip';
    case Experience = 'experience';

    public function label(): string
    {
        return match ($this) {
            self::Question => 'Question',
            self::Idea => 'Idea',
            self::StudyTip => 'Study tip',
            self::Experience => 'Experience',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Question => 'Ask the community for help',
            self::Idea => 'Share an idea or insight',
            self::StudyTip => 'Pass along a useful study tip',
            self::Experience => 'Share your exam or admission experience',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Question => 'indigo',
            self::Idea => 'violet',
            self::StudyTip => 'emerald',
            self::Experience => 'amber',
        };
    }
}
