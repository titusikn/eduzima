<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BiometricDevice extends BaseModel
{
    use BelongsToSchool, HasUuid;

    protected $fillable = [
        'name', 'device_uid', 'device_type', 'location', 'api_secret', 'is_active', 'config', 'last_sync_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'config' => 'array',
            'last_sync_at' => 'datetime',
        ];
    }

    public function studentAttendance(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function teacherAttendance(): HasMany
    {
        return $this->hasMany(TeacherAttendanceLog::class);
    }
}
