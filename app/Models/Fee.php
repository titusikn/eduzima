<?php

namespace App\Models;

use App\Enums\FeeStatus;
use App\Traits\BelongsToSchool;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fee extends BaseModel
{
    use BelongsToSchool, HasUuid;

    protected $fillable = [
        'student_id', 'fee_structure_id', 'scholarship_id', 'amount', 'discount_amount',
        'paid_amount', 'due_date', 'status', 'invoice_number', 'notes', 'reminder_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'due_date' => 'date',
            'status' => FeeStatus::class,
            'reminder_sent_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function feeStructure(): BelongsTo
    {
        return $this->belongsTo(FeeStructure::class);
    }

    public function scholarship(): BelongsTo
    {
        return $this->belongsTo(FeeScholarship::class, 'scholarship_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function netAmount(): float
    {
        return max(0, (float) $this->amount - (float) $this->discount_amount);
    }

    public function balance(): float
    {
        return max(0, $this->netAmount() - (float) $this->paid_amount);
    }

    public function recalculateStatus(): void
    {
        $net = $this->netAmount();
        $paid = (float) $this->paid_amount;

        if ($paid <= 0) {
            $status = $this->due_date && $this->due_date->isPast() ? FeeStatus::Overdue : FeeStatus::Pending;
        } elseif ($paid >= $net) {
            $status = FeeStatus::Paid;
        } else {
            $status = FeeStatus::Partial;
        }

        $this->update(['status' => $status]);
    }
}
