<?php



namespace App\Portal\Models;



use App\Portal\Enums\PortalPaymentStatus;

use App\Traits\HasUuid;

use Illuminate\Database\Eloquent\Relations\BelongsTo;



class PortalPayment extends PortalModel

{

    use HasUuid;



    protected $fillable = [

        'user_id', 'plan_id', 'exam_category_id', 'entitlement_id',

        'reference', 'gateway', 'amount', 'currency',

        'status', 'paid_at', 'gateway_response', 'meta',

    ];



    protected function casts(): array

    {

        return [

            'amount' => 'decimal:2',

            'status' => PortalPaymentStatus::class,

            'paid_at' => 'datetime',

            'gateway_response' => 'array',

            'meta' => 'array',

        ];

    }



    public function user(): BelongsTo

    {

        return $this->belongsTo(PortalUser::class, 'user_id');

    }



    public function plan(): BelongsTo

    {

        return $this->belongsTo(PortalPlan::class, 'plan_id');

    }



    public function category(): BelongsTo

    {

        return $this->belongsTo(PortalExamCategory::class, 'exam_category_id');

    }



    public function entitlement(): BelongsTo

    {

        return $this->belongsTo(PortalEntitlement::class, 'entitlement_id');

    }



    public function isPaid(): bool

    {

        return $this->status === PortalPaymentStatus::Paid;

    }

    public function descriptionLabel(): string
    {
        if ($this->category) {
            return $this->category->name;
        }

        if ($this->plan?->product) {
            return $this->plan->product->name;
        }

        return 'Exam access';
    }

}


