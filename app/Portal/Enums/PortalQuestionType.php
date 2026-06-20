<?php

namespace App\Portal\Enums;

enum PortalQuestionType: string
{
    case Text = 'text';
    case Image = 'image';
    case Diagram = 'diagram';
    case Formula = 'formula';

    public function label(): string
    {
        return match ($this) {
            self::Text => 'Text',
            self::Image => 'Image',
            self::Diagram => 'Diagram',
            self::Formula => 'Mathematical formula',
        };
    }
}
