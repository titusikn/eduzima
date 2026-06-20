<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CbtExam extends BaseModel
{
    use BelongsToSchool, HasUuid, SoftDeletes;

    protected $table = 'cbt_exams';

    protected $fillable = [
        'school_id', 'question_bank_id', 'section_id', 'subject_id', 'teacher_id', 'title', 'instructions',
        'duration_minutes', 'starts_at', 'ends_at', 'questions_count', 'randomize_questions',
        'randomize_options', 'auto_grade', 'show_results', 'max_attempts', 'anti_cheat_enabled',
        'max_tab_switches', 'pass_percentage', 'is_published',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'randomize_questions' => 'boolean',
            'randomize_options' => 'boolean',
            'auto_grade' => 'boolean',
            'show_results' => 'boolean',
            'anti_cheat_enabled' => 'boolean',
            'is_published' => 'boolean',
            'pass_percentage' => 'decimal:2',
        ];
    }

    public function questionBank(): BelongsTo
    {
        return $this->belongsTo(QuestionBank::class);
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

    public function attempts(): HasMany
    {
        return $this->hasMany(CbtExamAttempt::class, 'cbt_exam_id');
    }

    public function isScheduledOpen(): bool
    {
        $now = now();

        if ($this->starts_at && $now->lt($this->starts_at)) {
            return false;
        }

        if ($this->ends_at && $now->gt($this->ends_at)) {
            return false;
        }

        return $this->is_published;
    }
}
