<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolTimetableSetting extends Model
{
    protected $fillable = [
        'school_id', 'days', 'periods_per_day', 'day_start_time',
        'period_minutes', 'break_after_period', 'break_minutes',
    ];

    protected function casts(): array
    {
        return [
            'days' => 'array',
            'day_start_time' => 'datetime:H:i',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function dayList(): array
    {
        return $this->days ?? ['monday', 'tuesday', 'wednesday', 'thursday', 'friday'];
    }
}
