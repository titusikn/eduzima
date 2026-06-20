<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdmissionComment extends BaseModel
{
    use BelongsToSchool, HasUuid;

    protected $fillable = [
        'school_id', 'admission_id', 'user_id', 'body', 'is_internal', 'workflow_from', 'workflow_to',
    ];

    protected function casts(): array
    {
        return ['is_internal' => 'boolean'];
    }

    public function admission(): BelongsTo
    {
        return $this->belongsTo(Admission::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
