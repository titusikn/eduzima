<?php

namespace App\Models;

use App\Enums\AttendanceMethod;
use App\Enums\AttendanceStatus;
use App\Traits\BelongsToSchool;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends BaseModel
{
    use BelongsToSchool, HasUuid;

    protected $table = 'attendance';

    protected $fillable = [
        'student_id', 'section_id', 'date', 'status', 'remarks', 'marked_by',
        'method', 'check_in_at', 'qr_session_id', 'biometric_device_id',
        'biometric_external_id', 'parent_alert_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'status' => AttendanceStatus::class,
            'method' => AttendanceMethod::class,
            'check_in_at' => 'datetime',
            'parent_alert_sent_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function marker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by');
    }

    public function qrSession(): BelongsTo
    {
        return $this->belongsTo(AttendanceQrSession::class, 'qr_session_id');
    }

    public function biometricDevice(): BelongsTo
    {
        return $this->belongsTo(BiometricDevice::class);
    }
}
