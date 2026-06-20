<?php

namespace App\Http\Resources\Portal;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Portal\Models\PortalPayment */
class PortalPaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'reference' => $this->reference,
            'gateway' => $this->gateway,
            'amount' => (float) $this->amount,
            'currency' => $this->currency,
            'status' => $this->status?->value,
            'paid_at' => $this->paid_at?->toIso8601String(),
            'plan' => $this->whenLoaded('plan', fn () => [
                'uuid' => $this->plan?->uuid,
                'name' => $this->plan?->name,
            ]),
            'category' => $this->whenLoaded('category', fn () => [
                'uuid' => $this->category?->uuid,
                'name' => $this->category?->name,
            ]),
            'user' => $this->whenLoaded('user', fn () => [
                'uuid' => $this->user?->uuid,
                'name' => $this->user?->name,
                'email' => $this->user?->email,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
