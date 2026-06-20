<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Student */
class StudentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'admission_number' => $this->admission_number,
            'full_name' => $this->fullName(),
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'gender' => $this->gender,
            'status' => $this->status->value,
            'passport_url' => $this->passportUrl(),
            'class_label' => $this->when(
                $this->relationLoaded('section'),
                fn () => $this->section?->schoolClass
                    ? "{$this->section->schoolClass->name} — {$this->section->name}"
                    : $this->section?->name,
            ),
            'section' => $this->whenLoaded('section', fn () => new SectionResource($this->section)),
        ];
    }
}
