<?php

namespace App\Models;

use App\Enums\HostelGender;
use App\Traits\BelongsToSchool;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Hostel extends BaseModel
{
    use BelongsToSchool, HasUuid, SoftDeletes;

    protected $fillable = [
        'school_id', 'name', 'code', 'gender', 'address', 'description',
        'warden_name', 'warden_phone', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'gender' => HostelGender::class,
            'is_active' => 'boolean',
        ];
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(HostelRoom::class);
    }
}
