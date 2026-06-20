<?php

namespace App\Models;

use App\Enums\AdmissionStatus;
use App\Traits\BelongsToSchool;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Admission extends BaseModel
{
    use BelongsToSchool, HasUuid, SoftDeletes;

    protected $fillable = [
        'school_id', 'class_id', 'application_number', 'admission_number', 'first_name', 'other_name', 'last_name',
        'email', 'phone', 'date_of_birth', 'gender', 'address', 'parent_name', 'parent_phone',
        'parent_email', 'previous_school', 'notes', 'status', 'workflow_step', 'submitted_at',
        'entrance_exam_score', 'entrance_exam_scheduled_at', 'rejection_reason',
        'reviewed_by', 'reviewed_at', 'offer_letter_sent_at', 'student_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => AdmissionStatus::class,
            'date_of_birth' => 'date',
            'submitted_at' => 'datetime',
            'entrance_exam_scheduled_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'offer_letter_sent_at' => 'datetime',
            'entrance_exam_score' => 'decimal:2',
        ];
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(AdmissionDocument::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(AdmissionComment::class)->latest();
    }

    public function fullName(): string
    {
        return trim(implode(' ', array_filter([$this->first_name, $this->other_name, $this->last_name])));
    }
}
