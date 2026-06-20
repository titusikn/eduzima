<?php

namespace App\Portal\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PortalPlan extends PortalModel
{
    use HasUuid;

    protected $fillable = [
        'product_id', 'name', 'billing_cycle', 'price', 'currency',
        'duration_days', 'attempt_limit', 'features', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'features' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function planAttemptLimit(): int
    {
        return max(1, (int) ($this->attempt_limit ?? config('cbt_portal.default_plan_attempts', 5)));
    }

    public function accessLabel(): string
    {
        return $this->planAttemptLimit().' CBT attempt'.($this->planAttemptLimit() === 1 ? '' : 's');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(PortalProduct::class, 'product_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PortalPayment::class, 'plan_id');
    }
}
