<?php

namespace App\Models;

use App\Enums\PlatformInvoiceStatus;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformInvoice extends BaseModel
{
    use HasUuid;

    protected $fillable = [
        'school_id', 'subscription_id', 'invoice_number', 'amount', 'currency',
        'status', 'description', 'period_start', 'period_end', 'paid_at', 'meta',
    ];

    protected function casts(): array
    {
        return [
            'status' => PlatformInvoiceStatus::class,
            'amount' => 'decimal:2',
            'period_start' => 'date',
            'period_end' => 'date',
            'paid_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }
}
