<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class PlatformScheduledJob extends BaseModel
{
    protected $fillable = [
        'key', 'name', 'description', 'category', 'command',
        'schedule_type', 'schedule_time', 'is_enabled',
        'last_run_at', 'last_run_status', 'last_run_message', 'last_duration_ms',
        'run_count', 'success_count', 'failure_count', 'skipped_count',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'last_run_at' => 'datetime',
        ];
    }

    public function runs(): HasMany
    {
        return $this->hasMany(PlatformScheduledJobRun::class);
    }

    public function scheduleLabel(): string
    {
        return match ($this->schedule_type) {
            'daily_at' => 'Daily at '.($this->schedule_time ?? '—'),
            default => ucfirst(str_replace('_', ' ', $this->schedule_type)),
        };
    }

    public function categoryLabel(): string
    {
        return config("scheduler.categories.{$this->category}", ucfirst($this->category));
    }
}
