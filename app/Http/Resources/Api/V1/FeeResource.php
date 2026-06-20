<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Fee */
class FeeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'invoice_number' => $this->invoice_number,
            'amount' => (float) $this->amount,
            'discount_amount' => (float) $this->discount_amount,
            'paid_amount' => (float) $this->paid_amount,
            'balance' => $this->balance(),
            'due_date' => $this->due_date?->toDateString(),
            'status' => $this->status->value,
            'notes' => $this->notes,
            'student' => $this->whenLoaded('student', fn () => new StudentResource($this->student)),
            'structure' => $this->whenLoaded('feeStructure', fn () => [
                'name' => $this->feeStructure?->name,
                'code' => $this->feeStructure?->code,
            ]),
        ];
    }
}
