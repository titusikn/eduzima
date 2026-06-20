<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentPromotion extends BaseModel
{
    use BelongsToSchool, HasUuid;

    protected $fillable = [
        'school_id', 'student_id', 'from_section_id', 'to_section_id', 'academic_year_id',
        'promotion_type', 'notes', 'promoted_by', 'effective_date',
    ];

    protected function casts(): array
    {
        return ['effective_date' => 'date'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function fromSection(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'from_section_id');
    }

    public function toSection(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'to_section_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function promoter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'promoted_by');
    }

    public function sectionPlacementLabel(?Section $section): string
    {
        if (! $section) {
            return '—';
        }

        $section->loadMissing('schoolClass');
        $grade = $section->schoolClass?->name;

        if ($grade) {
            return "{$grade} — {$section->name}";
        }

        return $section->name;
    }
}
