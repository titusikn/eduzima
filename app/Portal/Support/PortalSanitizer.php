<?php

namespace App\Portal\Support;

class PortalSanitizer
{
    /**
     * Strip dangerous HTML/scripts from user-generated text (XSS mitigation).
     */
    public static function text(?string $value, int $maxLength = 10000): string
    {
        if ($value === null) {
            return '';
        }

        $clean = strip_tags($value);
        $clean = preg_replace('/javascript\s*:/i', '', $clean) ?? $clean;
        $clean = preg_replace('/on\w+\s*=/i', '', $clean) ?? $clean;

        return mb_substr(trim($clean), 0, $maxLength);
    }

    public static function title(?string $value, int $maxLength = 255): string
    {
        return self::text($value, $maxLength);
    }
}
