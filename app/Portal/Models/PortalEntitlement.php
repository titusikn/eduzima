<?php

namespace App\Portal\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortalEntitlement extends PortalModel
{
    use HasUuid;

    protected $fillable = [
        'user_id', 'product_id', 'plan_id', 'status',
        'starts_at', 'ends_at', 'attempts_used', 'meta',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(PortalUser::class, 'user_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(PortalProduct::class, 'product_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(PortalPlan::class, 'plan_id');
    }

    public function isActive(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        if ($this->ends_at && $this->ends_at->isPast()) {
            return false;
        }

        return true;
    }
}
