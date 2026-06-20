<?php

namespace App\Models;

use App\Enums\HostelRoomType;
use App\Traits\BelongsToSchool;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class HostelRoom extends BaseModel
{
    use BelongsToSchool, HasUuid, SoftDeletes;

    protected $fillable = [
        'school_id', 'hostel_id', 'room_number', 'floor', 'room_type',
        'capacity', 'notes', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'room_type' => HostelRoomType::class,
            'capacity' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function hostel(): BelongsTo
    {
        return $this->belongsTo(Hostel::class);
    }

    public function beds(): HasMany
    {
        return $this->hasMany(HostelBed::class);
    }
}
