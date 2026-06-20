<?php

namespace App\Models;

use App\Enums\QuestionType;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Question extends Model
{
    use HasUuid;

    protected $fillable = [
        'question_bank_id', 'stem', 'type', 'options', 'correct_answer',
        'marks', 'explanation', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'type' => QuestionType::class,
            'options' => 'array',
            'correct_answer' => 'array',
            'marks' => 'decimal:2',
        ];
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(QuestionBank::class, 'question_bank_id');
    }
}
