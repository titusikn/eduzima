<?php

namespace App\Models;

use App\Enums\ScholarshipType;
use App\Traits\BelongsToSchool;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FeeScholarship extends BaseModel
{
    use BelongsToSchool, HasUuid, SoftDeletes;

    protected $fillable = ['name', 'type', 'value', 'description', 'is_active'];

    protected function casts(): array
    {
        return [
            'type' => ScholarshipType::class,
            'value' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function fees(): HasMany
    {
        return $this->hasMany(Fee::class, 'scholarship_id');
    }

    public function calculateDiscount(float $amount): float
    {
        return match ($this->type) {
            ScholarshipType::Percentage => round($amount * ((float) $this->value / 100), 2),
            ScholarshipType::Fixed => min((float) $this->value, $amount),
        };
    }
}
