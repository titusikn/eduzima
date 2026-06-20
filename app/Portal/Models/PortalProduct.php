<?php

namespace App\Portal\Models;

use App\Portal\Enums\PortalProductType;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PortalProduct extends PortalModel
{
    use HasUuid;

    protected $fillable = [
        'code', 'type', 'name', 'description', 'is_active', 'sort_order', 'meta',
    ];

    protected function casts(): array
    {
        return [
            'type' => PortalProductType::class,
            'is_active' => 'boolean',
            'meta' => 'array',
        ];
    }

    public function plans(): HasMany
    {
        return $this->hasMany(PortalPlan::class, 'product_id');
    }
}
