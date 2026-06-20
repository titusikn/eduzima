<?php

namespace App\Models;

use App\Enums\HostelAllocationStatus;
use App\Enums\HostelBedStatus;
use App\Traits\BelongsToSchool;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class HostelBed extends BaseModel
{
    use BelongsToSchool, HasUuid;

    protected $fillable = [
        'school_id', 'hostel_room_id', 'label', 'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => HostelBedStatus::class,
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(HostelRoom::class, 'hostel_room_id');
    }

    public function activeAllocation(): HasOne
    {
        return $this->hasOne(HostelAllocation::class)
            ->where('status', HostelAllocationStatus::Active->value);
    }
}
