<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ResultReportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var array{batch: \App\Models\ResultBatch, student: \App\Models\Student, summary: \App\Models\ResultSummary, scores: \Illuminate\Support\Collection} $report */
        $report = $this->resource;

        return [
            'batch' => new ResultBatchResource($report['batch']),
            'student' => new StudentResource($report['student']),
            'summary' => [
                'average' => $report['summary']->average,
                'overall_grade' => $report['summary']->overall_grade,
                'gpa' => $report['summary']->gpa,
                'position' => $report['summary']->position,
                'teacher_comment' => $report['summary']->teacher_comment,
                'principal_comment' => $report['summary']->principal_comment,
            ],
            'scores' => $report['scores']->map(fn ($score) => [
                'subject' => $score->subject?->name,
                'ca_score' => $score->ca_score,
                'exam_score' => $score->exam_score,
                'total_score' => $score->total_score,
                'grade' => $score->grade,
            ])->values()->all(),
        ];
    }
}
