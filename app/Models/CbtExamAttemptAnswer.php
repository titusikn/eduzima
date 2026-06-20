<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CbtExamAttemptAnswer extends Model
{
    protected $table = 'cbt_exam_attempt_answers';

    protected $fillable = [
        'cbt_exam_attempt_id', 'question_id', 'answer', 'is_correct', 'marks_awarded',
    ];

    protected function casts(): array
    {
        return [
            'answer' => 'array',
            'is_correct' => 'boolean',
            'marks_awarded' => 'decimal:2',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(CbtExamAttempt::class, 'cbt_exam_attempt_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }
}
