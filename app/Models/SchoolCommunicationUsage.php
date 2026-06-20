<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolCommunicationUsage extends Model
{
    protected $table = 'school_communication_usage';

    protected $fillable = [
        'school_id',
        'metric',
        'period',
        'count',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
