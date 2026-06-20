<?php

namespace App\Http\Resources\Portal;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Portal\Models\PortalExamAttempt */
class PortalResultResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'status' => $this->status?->value,
            'practice_mode' => $this->practice_mode?->value,
            'score' => $this->score,
            'max_score' => $this->max_score,
            'percentage' => $this->percentage,
            'grade' => $this->grade,
            'passed' => $this->passed,
            'rank_position' => $this->rank_position,
            'total_participants' => $this->total_participants,
            'time_spent_seconds' => $this->time_spent_seconds,
            'started_at' => $this->started_at?->toIso8601String(),
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'exam' => $this->whenLoaded('pack', fn () => [
                'uuid' => $this->pack?->uuid,
                'title' => $this->pack?->title,
                'exam_type' => $this->pack?->exam_type?->value,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
