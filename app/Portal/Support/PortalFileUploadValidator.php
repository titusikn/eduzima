<?php

namespace App\Portal\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class PortalFileUploadValidator
{
    /** @return array<string, mixed> */
    public static function questionImageRules(): array
    {
        return [
            'image' => ['nullable', 'file', 'image', 'mimes:jpeg,jpg,png,gif,webp', 'max:4096'],
        ];
    }

    /** @return array<string, mixed> */
    public static function importFileRules(): array
    {
        return [
            'importFile' => ['required', 'file', 'mimes:json,xlsx,xls', 'max:10240'],
        ];
    }

    public static function assertStudyGroupFile(UploadedFile $file): void
    {
        $maxKb = (int) config('cbt_portal.study_groups.max_file_size_kb', 20480);
        $maxBytes = $maxKb * 1024;

        if ($file->getSize() > $maxBytes) {
            throw new RuntimeException("File exceeds maximum size of {$maxKb} KB.");
        }

        $allowedMimes = [
            'application/pdf',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'application/vnd.ms-powerpoint',
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
            'video/mp4',
            'video/webm',
            'video/quicktime',
        ];

        $allowedExtensions = ['pdf', 'docx', 'doc', 'pptx', 'ppt', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'webm', 'mov'];

        $mime = $file->getMimeType();
        $ext = strtolower($file->getClientOriginalExtension());

        if (! in_array($mime, $allowedMimes, true) && ! in_array($ext, $allowedExtensions, true)) {
            throw new RuntimeException('Unsupported file type. Upload PDF, DOCX, PPT, images, or videos only.');
        }

        if (! $file->isValid()) {
            throw ValidationException::withMessages([
                'file' => ['The uploaded file is invalid or corrupted.'],
            ]);
        }
    }
}
