<?php

namespace App\Portal\Livewire;

use App\Portal\Enums\PortalExamAttemptStatus;
use App\Portal\Models\PortalExamAttempt;
use App\Portal\Services\PortalResultService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.portal')]
#[Title('Result Summary')]
class PortalResultShow extends Component
{
    public PortalExamAttempt $attempt;

    public function mount(PortalExamAttempt $attempt): void
    {
        abort_unless(auth('portal')->user()?->hasPortalPermission('results.view'), 403);
        abort_unless($attempt->user_id === auth('portal')->id(), 403);
        abort_unless(in_array($attempt->status, [
            PortalExamAttemptStatus::Submitted,
            PortalExamAttemptStatus::Flagged,
            PortalExamAttemptStatus::Expired,
        ], true), 404);

        $this->attempt = $attempt;
    }

    public function render(PortalResultService $results): mixed
    {
        $summary = $results->summary($this->attempt);
        $subjectPerformance = $results->subjectPerformanceForUser(auth('portal')->user());

        return view('portal.livewire.result-show', [
            'summary' => $summary,
            'subjectPerformance' => $subjectPerformance,
            'chartData' => $this->chartData($summary['analytics'], $subjectPerformance),
        ]);
    }

    /**
     * @param  array<string, mixed>  $analytics
     * @param  list<array{subject: string, attempts: int, average: float, best: float}>  $subjectPerformance
     * @return array<string, mixed>
     */
    protected function chartData(array $analytics, array $subjectPerformance): array
    {
        return [
            'performance' => [
                'labels' => ['Correct', 'Incorrect', 'Unanswered'],
                'values' => [
                    $analytics['correct_count'] ?? 0,
                    $analytics['incorrect_count'] ?? 0,
                    $analytics['unanswered_count'] ?? 0,
                ],
            ],
            'difficulty' => [
                'labels' => collect($analytics['by_difficulty'] ?? [])->pluck('label')->all(),
                'values' => collect($analytics['by_difficulty'] ?? [])->map(fn ($d) => $d['total'] ? round($d['correct'] / $d['total'] * 100, 1) : 0)->all(),
            ],
            'subjects' => [
                'labels' => collect($subjectPerformance)->pluck('subject')->all(),
                'values' => collect($subjectPerformance)->pluck('average')->all(),
            ],
        ];
    }
}
