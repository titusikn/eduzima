<?php

namespace App\Http\Resources\Portal;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Portal\Models\PortalExamPack */
class PortalExamResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description,
            'exam_type' => $this->exam_type?->value,
            'year' => $this->year,
            'institution' => $this->institution,
            'duration_minutes' => $this->duration_minutes,
            'question_count' => $this->question_count,
            'total_marks' => $this->total_marks,
            'pass_mark' => $this->pass_mark,
            'max_attempts' => $this->max_attempts,
            'is_published' => $this->is_published,
            'requires_entitlement' => $this->requires_entitlement,
            'starts_at' => $this->starts_at?->toIso8601String(),
            'ends_at' => $this->ends_at?->toIso8601String(),
            'category' => $this->whenLoaded('category', fn () => [
                'uuid' => $this->category?->uuid,
                'name' => $this->category?->name,
            ]),
            'subject' => $this->whenLoaded('subject', fn () => [
                'uuid' => $this->subject?->uuid,
                'name' => $this->subject?->name,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
