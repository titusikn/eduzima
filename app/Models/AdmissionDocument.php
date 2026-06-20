<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class AdmissionDocument extends BaseModel
{
    use BelongsToSchool, HasUuid;

    protected $fillable = [
        'school_id', 'admission_id', 'title', 'type', 'file_path', 'mime_type', 'file_size',
    ];

    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class);
    }

    public function fileUrl(): ?string
    {
        if (! $this->file_path || ! Storage::disk('public')->exists($this->file_path)) {
            return null;
        }

        return asset('storage/'.$this->file_path);
    }
}
