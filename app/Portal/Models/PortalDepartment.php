<?php

namespace App\Portal\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PortalDepartment extends PortalModel
{
    use HasUuid;

    protected $fillable = [
        'faculty_id', 'name', 'slug', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function faculty(): BelongsTo
    {
        return $this->belongsTo(PortalFaculty::class, 'faculty_id');
    }

    public function packs(): HasMany
    {
        return $this->hasMany(PortalExamPack::class, 'department_id');
    }
}
