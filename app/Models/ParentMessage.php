<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParentMessage extends BaseModel
{
    use BelongsToSchool, HasUuid;

    protected $fillable = [
        'parent_id', 'student_id', 'sender_id', 'subject', 'body', 'is_from_parent', 'read_at',
    ];

    protected function casts(): array
    {
        return [
            'is_from_parent' => 'boolean',
            'read_at' => 'datetime',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(ParentModel::class, 'parent_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
