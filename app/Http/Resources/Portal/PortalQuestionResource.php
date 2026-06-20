<?php

namespace App\Http\Resources\Portal;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Portal\Models\PortalQuestion */
class PortalQuestionResource extends JsonResource
{
    public function __construct(
        $resource,
        protected bool $includeAnswers = false,
    ) {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'body' => $this->body,
            'explanation' => $this->when($this->includeAnswers, $this->explanation),
            'question_type' => $this->question_type?->value,
            'difficulty' => $this->difficulty?->value,
            'marks' => $this->marks,
            'image_url' => $this->imageUrl(),
            'pack_uuid' => $this->whenLoaded('pack', fn () => $this->pack?->uuid),
            'subject' => $this->whenLoaded('subject', fn () => [
                'uuid' => $this->subject?->uuid,
                'name' => $this->subject?->name,
            ]),
            'options' => $this->whenLoaded('options', function () {
                return $this->options->map(fn ($opt) => [
                    'uuid' => $opt->uuid,
                    'label' => $opt->label,
                    'body' => $opt->body,
                    'is_correct' => $this->includeAnswers ? $opt->is_correct : null,
                ]);
            }),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
