<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceSetting extends Model
{
    protected $fillable = [
        'school_id', 'alert_on_absent', 'alert_on_late', 'alert_on_excused',
        'biometric_enabled', 'qr_session_hours',
    ];

    protected function casts(): array
    {
        return [
            'alert_on_absent' => 'boolean',
            'alert_on_late' => 'boolean',
            'alert_on_excused' => 'boolean',
            'biometric_enabled' => 'boolean',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
