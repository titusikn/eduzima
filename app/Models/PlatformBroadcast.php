<?php

namespace App\Models;

use App\Enums\PlatformBroadcastAudience;
use App\Enums\PlatformStaffFilter;
use App\Enums\PlatformStudentFilter;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformBroadcast extends BaseModel
{
    use HasUuid;

    protected $fillable = [
        'sent_by', 'subject', 'body', 'audience', 'student_filter', 'staff_filter',
        'recipient_count', 'sent_count', 'failed_count', 'sent_at', 'meta',
    ];

    protected function casts(): array
    {
        return [
            'audience' => PlatformBroadcastAudience::class,
            'student_filter' => PlatformStudentFilter::class,
            'staff_filter' => PlatformStaffFilter::class,
            'sent_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }
}
