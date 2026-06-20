<?php

namespace App\Portal\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortalExamAnswer extends PortalModel
{
    protected $fillable = [
        'attempt_id', 'question_id', 'selected_option_id', 'is_correct', 'marks_awarded',
    ];

    protected function casts(): array
    {
        return ['is_correct' => 'boolean'];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(PortalExamAttempt::class, 'attempt_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(PortalQuestion::class, 'question_id');
    }

    public function selectedOption(): BelongsTo
    {
        return $this->belongsTo(PortalQuestionOption::class, 'selected_option_id');
    }
}
