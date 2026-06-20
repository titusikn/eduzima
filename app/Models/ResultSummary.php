<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResultSummary extends BaseModel
{
    use BelongsToSchool, HasUuid;

    protected $fillable = [
        'school_id', 'result_batch_id', 'student_id',
        'total_obtained', 'total_possible', 'average', 'gpa', 'position', 'overall_grade',
        'teacher_comment', 'principal_comment',
    ];

    protected function casts(): array
    {
        return [
            'total_obtained' => 'decimal:2',
            'total_possible' => 'decimal:2',
            'average' => 'decimal:2',
            'gpa' => 'decimal:2',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ResultBatch::class, 'result_batch_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
