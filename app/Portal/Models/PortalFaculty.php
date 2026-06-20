<?php

namespace App\Portal\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PortalFaculty extends PortalModel
{
    use HasUuid;

    protected $fillable = [
        'university_id', 'name', 'slug', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function university(): BelongsTo
    {
        return $this->belongsTo(PortalUniversity::class, 'university_id');
    }

    public function departments(): HasMany
    {
        return $this->hasMany(PortalDepartment::class, 'faculty_id')->orderBy('sort_order');
    }
}
