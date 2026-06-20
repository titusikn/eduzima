<?php

namespace App\Portal\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortalQuestionOption extends PortalModel
{
    protected $fillable = ['question_id', 'label', 'body', 'is_correct', 'sort_order'];

    protected function casts(): array
    {
        return ['is_correct' => 'boolean'];
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(PortalQuestion::class, 'question_id');
    }
}
