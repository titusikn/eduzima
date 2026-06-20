<?php

namespace App\Portal\Models;

use App\Portal\Enums\PortalStudyGroupResourceType;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class PortalStudyGroupResource extends PortalModel
{
    use HasUuid, SoftDeletes;

    protected $fillable = [
        'group_id', 'user_id', 'title', 'description', 'resource_type',
        'file_path', 'original_name', 'mime_type', 'file_size', 'body',
    ];

    protected function casts(): array
    {
        return [
            'resource_type' => PortalStudyGroupResourceType::class,
            'file_size' => 'integer',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(PortalStudyGroup::class, 'group_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(PortalUser::class, 'user_id');
    }

    public function isFile(): bool
    {
        return $this->resource_type !== PortalStudyGroupResourceType::Note;
    }

    public function formattedSize(): ?string
    {
        if ($this->file_size === null) {
            return null;
        }

        $units = ['B', 'KB', 'MB', 'GB'];
        $size = (float) $this->file_size;
        $i = 0;

        while ($size >= 1024 && $i < count($units) - 1) {
            $size /= 1024;
            $i++;
        }

        return round($size, 1).' '.$units[$i];
    }

    public function deleteFile(): void
    {
        if ($this->file_path && Storage::disk('portal')->exists($this->file_path)) {
            Storage::disk('portal')->delete($this->file_path);
        }
    }
}
