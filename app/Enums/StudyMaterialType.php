<?php

namespace App\Enums;

enum StudyMaterialType: string
{
    case Document = 'document';
    case Video = 'video';
    case Link = 'link';

    public function label(): string
    {
        return match ($this) {
            self::Document => 'Document / PDF',
            self::Video => 'Video lesson',
            self::Link => 'External link',
        };
    }
}
