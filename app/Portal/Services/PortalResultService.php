<?php

namespace App\Portal\Services;

use App\Portal\Enums\PortalExamAttemptStatus;
use App\Portal\Models\PortalExamAttempt;
use App\Portal\Models\PortalExamPack;
use App\Portal\Models\PortalQuestion;
use App\Portal\Models\PortalUser;
use App\Portal\Support\PortalGradeScale;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class PortalResultService
{
    /**
     * Finalize grading metadata after answers are scored.
     */
    public function finalizeAttempt(PortalExamAttempt $attempt): PortalExamAttempt
    {
        $attempt = $attempt->fresh(['pack.subject', 'pack.category', 'user', 'answers']);
        $analytics = $this->buildAttemptAnalytics($attempt);
        $grade = PortalGradeScale::letter((float) $attempt->percentage);
        [$position, $total] = $this->calculateRank($attempt);

        $attempt->update([
            'grade' => $grade,
            'rank_position' => $position,
            'total_participants' => $total,
            'meta' => array_merge($attempt->meta ?? [], ['analytics' => $analytics]),
        ]);

        return $attempt->fresh(['pack.subject', 'pack.category', 'user']);
    }

    /**
     * @return array{position: int|null, total: int}
     */
    public function calculateRank(PortalExamAttempt $attempt): array
    {
        $completed = PortalExamAttempt::query()
            ->where('pack_id', $attempt->pack_id)
            ->whereIn('status', [
                PortalExamAttemptStatus::Submitted,
                PortalExamAttemptStatus::Flagged,
                PortalExamAttemptStatus::Expired,
            ])
            ->whereNotNull('submitted_at')
            ->orderByDesc('score')
            ->orderByDesc('percentage')
            ->orderBy('time_spent_seconds')
            ->get(['id', 'score', 'percentage', 'time_spent_seconds']);

        $total = $completed->count();
        $position = $completed->search(fn ($row) => $row->id === $attempt->id);

        return [
            $position === false ? null : $position + 1,
            $total,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function buildAttemptAnalytics(PortalExamAttempt $attempt): array
    {
        $questions = PortalQuestion::query()
            ->with(['subject', 'options'])
            ->whereIn('id', $attempt->question_ids ?? [])
            ->get()
            ->keyBy('id');

        $answers = $attempt->answers->keyBy('question_id');

        $byDifficulty = [];
        $bySubject = [];
        $correct = 0;
        $incorrect = 0;
        $unanswered = 0;

        foreach ($attempt->question_ids ?? [] as $qid) {
            $question = $questions->get($qid);
            if (! $question) {
                continue;
            }

            $answer = $answers->get($qid);
            $isCorrect = (bool) $answer?->is_correct;
            $hasAnswer = $answer?->selected_option_id !== null;

            if (! $hasAnswer) {
                $unanswered++;
            } elseif ($isCorrect) {
                $correct++;
            } else {
                $incorrect++;
            }

            $diffKey = $question->difficulty->value;
            $this->accumulateBucket($byDifficulty, $diffKey, $question->difficulty->label(), $isCorrect, $hasAnswer, (int) $question->marks);

            $subjectName = $question->subject?->name ?? $attempt->pack->subject?->name ?? 'General';
            $this->accumulateBucket($bySubject, (string) $question->subject_id, $subjectName, $isCorrect, $hasAnswer, (int) $question->marks);
        }

        $weakAreas = $this->areasFromBuckets(array_merge($byDifficulty, $bySubject), weak: true);
        $strongAreas = $this->areasFromBuckets(array_merge($byDifficulty, $bySubject), weak: false);

        return [
            'correct_count' => $correct,
            'incorrect_count' => $incorrect,
            'unanswered_count' => $unanswered,
            'by_difficulty' => array_values($byDifficulty),
            'by_subject' => array_values($bySubject),
            'weak_areas' => $weakAreas,
            'strong_areas' => $strongAreas,
        ];
    }

    /**
     * @param  array<string, array<string, mixed>>  $bucket
     */
    protected function accumulateBucket(array &$bucket, string $key, string $label, bool $isCorrect, bool $hasAnswer, int $marks): void
    {
        if (! isset($bucket[$key])) {
            $bucket[$key] = [
                'key' => $key,
                'label' => $label,
                'correct' => 0,
                'total' => 0,
                'marks_earned' => 0,
                'marks_possible' => 0,
            ];
        }

        $bucket[$key]['total']++;
        $bucket[$key]['marks_possible'] += $marks;

        if ($hasAnswer && $isCorrect) {
            $bucket[$key]['correct']++;
            $bucket[$key]['marks_earned'] += $marks;
        }
    }

    /**
     * @param  array<string, array<string, mixed>>  $buckets
     * @return list<array{label: string, percentage: float, correct: int, total: int}>
     */
    protected function areasFromBuckets(array $buckets, bool $weak): array
    {
        $areas = [];

        foreach ($buckets as $bucket) {
            if ($bucket['total'] === 0) {
                continue;
            }

            $pct = round(($bucket['correct'] / $bucket['total']) * 100, 1);

            if ($weak && $pct < 50) {
                $areas[] = [
                    'label' => $bucket['label'],
                    'percentage' => $pct,
                    'correct' => $bucket['correct'],
                    'total' => $bucket['total'],
                ];
            }

            if (! $weak && $pct >= 75) {
                $areas[] = [
                    'label' => $bucket['label'],
                    'percentage' => $pct,
                    'correct' => $bucket['correct'],
                    'total' => $bucket['total'],
                ];
            }
        }

        usort($areas, fn ($a, $b) => $weak ? $a['percentage'] <=> $b['percentage'] : $b['percentage'] <=> $a['percentage']);

        return $areas;
    }

    /**
     * @return array<string, mixed>
     */
    public function summary(PortalExamAttempt $attempt): array
    {
        $attempt = $attempt->load(['pack.subject', 'pack.category', 'user']);
        $analytics = $attempt->meta['analytics'] ?? $this->buildAttemptAnalytics($attempt);
        $grade = $attempt->grade ?? PortalGradeScale::letter((float) $attempt->percentage);

        return [
            'attempt' => $attempt,
            'score' => $attempt->score,
            'max_score' => $attempt->max_score,
            'percentage' => (float) $attempt->percentage,
            'grade' => $grade,
            'grade_label' => PortalGradeScale::label($grade),
            'passed' => $attempt->passed,
            'position' => $attempt->rank_position,
            'total_participants' => $attempt->total_participants,
            'time_spent_seconds' => $attempt->time_spent_seconds,
            'analytics' => $analytics,
            'pack_stats' => $this->packStats($attempt->pack),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function packStats(PortalExamPack $pack): array
    {
        $attempts = PortalExamAttempt::query()
            ->where('pack_id', $pack->id)
            ->whereIn('status', [
                PortalExamAttemptStatus::Submitted,
                PortalExamAttemptStatus::Flagged,
                PortalExamAttemptStatus::Expired,
            ])
            ->get();

        return [
            'attempts' => $attempts->count(),
            'average' => round((float) $attempts->avg('percentage'), 1),
            'highest' => round((float) $attempts->max('percentage'), 1),
            'pass_rate' => $attempts->count() ? round($attempts->where('passed', true)->count() / $attempts->count() * 100, 1) : 0,
        ];
    }

    /**
     * Aggregate subject performance across all completed attempts for a user.
     *
     * @return list<array{subject: string, attempts: int, average: float, best: float}>
     */
    public function subjectPerformanceForUser(PortalUser $user): array
    {
        $attempts = PortalExamAttempt::query()
            ->with('pack.subject')
            ->where('user_id', $user->id)
            ->whereIn('status', [
                PortalExamAttemptStatus::Submitted,
                PortalExamAttemptStatus::Flagged,
                PortalExamAttemptStatus::Expired,
            ])
            ->get();

        $grouped = [];

        foreach ($attempts as $attempt) {
            $name = $attempt->pack->subject?->name ?? 'General';
            if (! isset($grouped[$name])) {
                $grouped[$name] = [];
            }
            $grouped[$name][] = (float) $attempt->percentage;
        }

        $rows = [];
        foreach ($grouped as $subject => $scores) {
            $rows[] = [
                'subject' => $subject,
                'attempts' => count($scores),
                'average' => round(array_sum($scores) / count($scores), 1),
                'best' => round(max($scores), 1),
            ];
        }

        usort($rows, fn ($a, $b) => $b['average'] <=> $a['average']);

        return $rows;
    }

    public function qrCodeDataUri(PortalExamAttempt $attempt): string
    {
        $url = route('learn.results.verify', $attempt);
        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'outputBase64' => true,
            'scale' => 5,
        ]);

        return (new QRCode($options))->render($url);
    }

    public function verificationPayload(PortalExamAttempt $attempt): ?array
    {
        if (! in_array($attempt->status, [
            PortalExamAttemptStatus::Submitted,
            PortalExamAttemptStatus::Flagged,
            PortalExamAttemptStatus::Expired,
        ], true)) {
            return null;
        }

        $attempt->load(['user', 'pack.subject', 'pack.category']);

        return [
            'valid' => true,
            'reference' => $attempt->uuid,
            'student' => $attempt->user->name,
            'exam' => $attempt->pack->title,
            'subject' => $attempt->pack->subject?->name,
            'category' => $attempt->pack->category?->name,
            'score' => $attempt->score,
            'max_score' => $attempt->max_score,
            'percentage' => (float) $attempt->percentage,
            'grade' => $attempt->grade ?? PortalGradeScale::letter((float) $attempt->percentage),
            'passed' => $attempt->passed,
            'submitted_at' => $attempt->submitted_at?->toIso8601String(),
        ];
    }

    public function resultsForUser(PortalUser $user): LengthAwarePaginator
    {
        return PortalExamAttempt::query()
            ->with(['pack.category', 'pack.subject'])
            ->where('user_id', $user->id)
            ->whereIn('status', [
                PortalExamAttemptStatus::Submitted,
                PortalExamAttemptStatus::Flagged,
                PortalExamAttemptStatus::Expired,
            ])
            ->latest('submitted_at')
            ->paginate(15);
    }
}
