<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Section */
class SectionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'name' => $this->name,
            'class_name' => $this->schoolClass?->name,
            'label' => $this->schoolClass
                ? "{$this->schoolClass->name} — {$this->name}"
                : $this->name,
            'is_current' => (bool) ($request->attributes->get('current_section_id') === $this->id),
        ];
    }
}
