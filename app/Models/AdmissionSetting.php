<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdmissionSetting extends BaseModel
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id', 'application_deadline', 'portal_intro', 'instructions', 'entrance_exam_enabled',
    ];

    protected function casts(): array
    {
        return [
            'application_deadline' => 'datetime',
            'entrance_exam_enabled' => 'boolean',
        ];
    }

    public function classConfigs(): HasMany
    {
        return $this->hasMany(AdmissionClassConfig::class, 'school_id', 'school_id');
    }
}
