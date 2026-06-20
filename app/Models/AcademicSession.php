<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\SoftDeletes;

class AcademicSession extends BaseModel
{
    use BelongsToSchool, HasUuid, SoftDeletes;

    protected $fillable = [
        'school_id', 'name', 'start_time', 'end_time', 'description', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function formattedStartTime(): ?string
    {
        return $this->formatTimeValue($this->start_time);
    }

    public function formattedEndTime(): ?string
    {
        return $this->formatTimeValue($this->end_time);
    }

    protected function formatTimeValue(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('H:i');
        }

        return substr((string) $value, 0, 5);
    }
}
