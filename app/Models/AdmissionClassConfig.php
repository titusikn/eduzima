<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdmissionClassConfig extends BaseModel
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id', 'class_id', 'quota', 'deadline', 'entrance_exam_required',
        'entrance_exam_at', 'entrance_exam_location', 'is_open',
    ];

    protected function casts(): array
    {
        return [
            'deadline' => 'datetime',
            'entrance_exam_required' => 'boolean',
            'entrance_exam_at' => 'datetime',
            'is_open' => 'boolean',
        ];
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function isFull(): bool
    {
        if ($this->quota <= 0) {
            return false;
        }

        $count = Admission::withoutGlobalScopes()
            ->where('school_id', $this->school_id)
            ->where('class_id', $this->class_id)
            ->whereIn('status', ['approved', 'submitted', 'under_review', 'exam_scheduled', 'interview_scheduled', 'waitlisted'])
            ->count();

        return $count >= $this->quota;
    }
}
