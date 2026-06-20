<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class AcademicTerm extends BaseModel
{
    use BelongsToSchool, HasUuid, SoftDeletes;

    protected $fillable = [
        'school_id', 'academic_year_id', 'name', 'start_date', 'end_date', 'is_current', 'description',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_current' => 'boolean',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function formattedStartDate(): string
    {
        return $this->formatDateValue($this->start_date);
    }

    public function formattedEndDate(): string
    {
        return $this->formatDateValue($this->end_date);
    }

    protected function formatDateValue(mixed $value): string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('M d, Y');
        }

        return \Carbon\Carbon::parse($value)->format('M d, Y');
    }

    public function startDateForInput(): string
    {
        if ($this->start_date instanceof \DateTimeInterface) {
            return $this->start_date->format('Y-m-d');
        }

        return \Carbon\Carbon::parse($this->start_date)->format('Y-m-d');
    }

    public function endDateForInput(): string
    {
        if ($this->end_date instanceof \DateTimeInterface) {
            return $this->end_date->format('Y-m-d');
        }

        return \Carbon\Carbon::parse($this->end_date)->format('Y-m-d');
    }
}
