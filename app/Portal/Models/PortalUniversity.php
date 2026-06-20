<?php

namespace App\Portal\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PortalUniversity extends PortalModel
{
    use HasUuid;

    protected $fillable = [
        'name', 'code', 'slug', 'description', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function faculties(): HasMany
    {
        return $this->hasMany(PortalFaculty::class, 'university_id')->orderBy('sort_order');
    }

    public function packs(): HasMany
    {
        return $this->hasMany(PortalExamPack::class, 'university_id');
    }
}
