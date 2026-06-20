<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceQrSession extends BaseModel
{
    use BelongsToSchool, HasUuid;

    protected $fillable = [
        'section_id', 'token', 'label', 'date', 'expires_at', 'is_active', 'scan_count', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(Attendance::class, 'qr_session_id');
    }

    public function isValid(): bool
    {
        return $this->is_active && $this->expires_at->isFuture();
    }

    public function scanUrl(): string
    {
        return route('attendance.qr.scan', ['token' => $this->token]);
    }
}
