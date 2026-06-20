<?php

namespace App\Models;

use App\Enums\StudyMaterialType;
use App\Traits\BelongsToSchool;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class StudyMaterial extends BaseModel
{
    use BelongsToSchool, HasUuid, SoftDeletes;

    protected $fillable = [
        'school_id', 'section_id', 'subject_id', 'teacher_id', 'title', 'type', 'description',
        'url', 'file_path', 'duration_seconds', 'is_published',
    ];

    protected function casts(): array
    {
        return [
            'type' => StudyMaterialType::class,
            'is_published' => 'boolean',
        ];
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }
}
