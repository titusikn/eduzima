<?php

namespace App\Models;

use App\Enums\ExamAttemptStatus;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CbtExamAttempt extends Model
{
    use HasUuid;

    protected $table = 'cbt_exam_attempts';

    protected $fillable = [
        'cbt_exam_id', 'student_id', 'question_ids', 'started_at', 'expires_at', 'submitted_at',
        'score', 'max_score', 'percentage', 'status', 'tab_switch_count', 'fullscreen_exit_count', 'violations',
    ];

    protected function casts(): array
    {
        return [
            'question_ids' => 'array',
            'started_at' => 'datetime',
            'expires_at' => 'datetime',
            'submitted_at' => 'datetime',
            'status' => ExamAttemptStatus::class,
            'violations' => 'array',
            'score' => 'decimal:2',
            'max_score' => 'decimal:2',
            'percentage' => 'decimal:2',
        ];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(CbtExam::class, 'cbt_exam_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(CbtExamAttemptAnswer::class, 'cbt_exam_attempt_id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast() && $this->status === ExamAttemptStatus::InProgress;
    }

    public function remainingSeconds(): int
    {
        return max(0, (int) now()->diffInSeconds($this->expires_at, false));
    }
}
