<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformScheduledJobRun extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'platform_scheduled_job_id', 'status', 'message', 'duration_ms', 'stats', 'manual',
    ];

    protected function casts(): array
    {
        return [
            'stats' => 'array',
            'manual' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(PlatformScheduledJob::class, 'platform_scheduled_job_id');
    }
}
