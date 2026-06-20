<?php

namespace App\Portal\Enums;

enum PortalStudyGroupResourceType: string
{
    case Pdf = 'pdf';
    case Docx = 'docx';
    case Ppt = 'ppt';
    case Image = 'image';
    case Video = 'video';
    case Note = 'note';

    public function label(): string
    {
        return match ($this) {
            self::Pdf => 'PDF',
            self::Docx => 'DOCX',
            self::Ppt => 'PPT',
            self::Image => 'Image',
            self::Video => 'Video',
            self::Note => 'Note',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Pdf => '📄',
            self::Docx => '📝',
            self::Ppt => '📊',
            self::Image => '🖼️',
            self::Video => '🎬',
            self::Note => '📋',
        };
    }

    /**
     * @return list<string>
     */
    public static function allowedExtensions(PortalStudyGroupResourceType $type): array
    {
        return match ($type) {
            self::Pdf => ['pdf'],
            self::Docx => ['doc', 'docx'],
            self::Ppt => ['ppt', 'pptx'],
            self::Image => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
            self::Video => ['mp4', 'webm', 'mov'],
            self::Note => [],
        };
    }

    public static function fromMimeOrExtension(?string $mime, ?string $extension): ?self
    {
        $ext = strtolower((string) $extension);

        return match (true) {
            $ext === 'pdf' || str_contains((string) $mime, 'pdf') => self::Pdf,
            in_array($ext, ['doc', 'docx'], true) || str_contains((string) $mime, 'word') => self::Docx,
            in_array($ext, ['ppt', 'pptx'], true) || str_contains((string) $mime, 'presentation') => self::Ppt,
            in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true) || str_starts_with((string) $mime, 'image/') => self::Image,
            in_array($ext, ['mp4', 'webm', 'mov'], true) || str_starts_with((string) $mime, 'video/') => self::Video,
            default => null,
        };
    }
}
