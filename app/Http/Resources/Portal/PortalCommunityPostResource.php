<?php

namespace App\Http\Resources\Portal;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Portal\Models\PortalCommunityPost */
class PortalCommunityPostResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'category' => $this->category?->value,
            'title' => $this->title,
            'body' => $this->body,
            'is_pinned' => $this->is_pinned,
            'is_locked' => $this->is_locked,
            'views_count' => $this->views_count,
            'comments_count' => $this->comments_count,
            'likes_count' => $this->likes_count,
            'author' => $this->whenLoaded('author', fn () => [
                'uuid' => $this->author?->uuid,
                'name' => $this->author?->name,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
