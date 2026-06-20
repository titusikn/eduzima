<?php

namespace App\Http\Resources\Portal;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Portal\Models\PortalStudyGroup */
class PortalStudyGroupResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'exam_focus' => $this->exam_focus,
            'visibility' => $this->visibility?->value,
            'members_count' => $this->members_count,
            'max_members' => $this->max_members,
            'is_active' => $this->is_active,
            'owner' => $this->whenLoaded('owner', fn () => [
                'uuid' => $this->owner?->uuid,
                'name' => $this->owner?->name,
            ]),
            'is_member' => $this->when(isset($this->is_member), (bool) $this->is_member),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
