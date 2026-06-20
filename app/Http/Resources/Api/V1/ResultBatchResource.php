<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\ResultBatch */
class ResultBatchResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'title' => $this->title,
            'status' => $this->status->value,
            'is_published' => $this->is_published,
            'published_at' => $this->published_at?->toIso8601String(),
            'term' => $this->whenLoaded('academicTerm', fn () => [
                'name' => $this->academicTerm?->name,
                'year' => $this->academicTerm?->academicYear?->name,
            ]),
            'section' => $this->whenLoaded('section', fn () => new SectionResource($this->section)),
        ];
    }
}
