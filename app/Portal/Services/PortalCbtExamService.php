<?php

namespace App\Portal\Services;

use App\Portal\Enums\PortalExamAttemptStatus;
use App\Portal\Enums\PortalPracticeMode;
use App\Portal\Exceptions\PortalExamMaxAttemptsReachedException;
use App\Portal\Models\PortalExamAnswer;
use App\Portal\Models\PortalExamAttempt;
use App\Portal\Models\PortalExamPack;
use App\Portal\Models\PortalQuestion;
use App\Portal\Models\PortalQuestionOption;
use App\Portal\Models\PortalUser;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class PortalCbtExamService
{
    public function paginateCategories(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = \App\Portal\Models\PortalExamCategory::query()->withCount('packs')->with('product.plans');

        if (! empty($filters['search'])) {
            $query->where('name', 'ilike', '%'.$filters['search'].'%');
        }

        return $query->orderBy('sort_order')->orderBy('name')->paginate($perPage);
    }

    public function saveCategory(array $data, ?\App\Portal\Models\PortalExamCategory $category = null): \App\Portal\Models\PortalExamCategory
    {
        $payload = [
            'name' => $data['name'],
            'slug' => $data['slug'] ?: Str::slug($data['name']),
            'description' => $data['description'] ?? null,
            'access_fee' => max(0, (float) ($data['access_fee'] ?? 0)),
            'is_active' => $data['is_active'] ?? true,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ];

        if ($category) {
            $category->update($payload);
            $category = $category->fresh();
        } else {
            $category = \App\Portal\Models\PortalExamCategory::query()->create($payload);
        }

        if ($category->requiresPayment()) {
            app(PortalPaymentService::class)->syncCategoryProduct($category);

            if (isset($data['plan_attempt_limit'])) {
                app(PortalPaymentService::class)->updatePlanAttemptLimit(
                    $category->fresh(),
                    (int) $data['plan_attempt_limit']
                );
            }
        }

        return $category->fresh(['product.plans']);
    }

    public function paginateSubjects(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = \App\Portal\Models\PortalExamSubject::query()->withCount('questions');

        if (! empty($filters['search'])) {
            $query->where('name', 'ilike', '%'.$filters['search'].'%');
        }

        return $query->orderBy('sort_order')->orderBy('name')->paginate($perPage);
    }

    public function saveSubject(array $data, ?\App\Portal\Models\PortalExamSubject $subject = null): \App\Portal\Models\PortalExamSubject
    {
        $payload = [
            'name' => $data['name'],
            'slug' => $data['slug'] ?: Str::slug($data['name']),
            'description' => $data['description'] ?? null,
            'is_active' => $data['is_active'] ?? true,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ];

        if ($subject) {
            $subject->update($payload);

            return $subject->fresh();
        }

        return \App\Portal\Models\PortalExamSubject::query()->create($payload);
    }

    public function paginatePacks(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = PortalExamPack::query()->with(['category', 'subject']);

        if (! empty($filters['search'])) {
            $query->where('title', 'ilike', '%'.$filters['search'].'%');
        }

        if (! empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        return $query->latest()->paginate($perPage);
    }

    public function savePack(array $data, ?PortalExamPack $pack = null): PortalExamPack
    {
        $payload = [
            'category_id' => $data['category_id'] ?: null,
            'university_id' => $data['university_id'] ?? null,
            'faculty_id' => $data['faculty_id'] ?? null,
            'department_id' => $data['department_id'] ?? null,
            'subject_id' => $data['subject_id'] ?: null,
            'exam_type' => $data['exam_type'] ?? 'mock_exam',
            'title' => $data['title'],
            'slug' => $data['slug'] ?: Str::slug($data['title']),
            'description' => $data['description'] ?? null,
            'instructions' => $data['instructions'] ?? null,
            'year' => $data['year'] ?? null,
            'institution' => $data['institution'] ?? null,
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
            'duration_minutes' => (int) ($data['duration_minutes'] ?? 60),
            'questions_to_serve' => $data['questions_to_serve'] ?? null,
            'is_published' => $data['is_published'] ?? false,
            'requires_entitlement' => $data['requires_entitlement'] ?? false,
            'max_attempts' => (int) ($data['max_attempts'] ?? 1),
            'retake_period_hours' => (int) ($data['retake_period_hours'] ?? 0),
            'pass_mark' => (int) ($data['pass_mark'] ?? 50),
            'warning_limit' => (int) ($data['warning_limit'] ?? 3),
            'auto_submit_on_warnings' => $data['auto_submit_on_warnings'] ?? true,
            'require_fullscreen' => $data['require_fullscreen'] ?? true,
            'shuffle_questions' => $data['shuffle_questions'] ?? true,
            'shuffle_options' => $data['shuffle_options'] ?? true,
        ];

        if (empty($payload['year']) && ! empty($payload['title'])) {
            if (preg_match('/\b(19|20)\d{2}\b/', $payload['title'], $matches)) {
                $payload['year'] = (int) $matches[0];
            }
        }

        if ($pack) {
            $pack->update($payload);
            $this->syncPackStats($pack->fresh());

            return $pack->fresh(['category', 'subject']);
        }

        $pack = PortalExamPack::query()->create($payload);
        $this->syncPackStats($pack);

        return $pack->fresh(['category', 'subject']);
    }

    public function syncPackStats(PortalExamPack $pack): void
    {
        $questions = $this->questionPoolForPack($pack);
        $pack->update([
            'question_count' => $questions->count(),
            'total_marks' => (int) $questions->sum('marks'),
        ]);
    }

    public function questionPoolForPack(PortalExamPack $pack): Collection
    {
        if ($pack->questions()->exists()) {
            return $pack->questions()->get();
        }

        if ($pack->subject_id) {
            return PortalQuestion::query()
                ->where('subject_id', $pack->subject_id)
                ->whereNull('pack_id')
                ->orderBy('sort_order')
                ->get();
        }

        return collect();
    }

    public function paginateQuestions(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = PortalQuestion::query()->with(['subject', 'pack', 'options']);

        if (! empty($filters['subject_id'])) {
            $query->where('subject_id', $filters['subject_id']);
        }

        if (! empty($filters['pack_id'])) {
            $query->where('pack_id', $filters['pack_id']);
        }

        if (! empty($filters['search'])) {
            $query->where('body', 'ilike', '%'.$filters['search'].'%');
        }

        return $query->orderBy('sort_order')->latest('id')->paginate($perPage);
    }

    public function saveQuestion(array $data, ?PortalQuestion $question = null): PortalQuestion
    {
        return DB::connection('cbt_portal')->transaction(function () use ($data, $question) {
            $payload = [
                'subject_id' => $data['subject_id'],
                'pack_id' => $data['pack_id'] ?? null,
                'sort_order' => (int) ($data['sort_order'] ?? 0),
                'question_type' => $data['question_type'] ?? 'text',
                'difficulty' => $data['difficulty'] ?? 'medium',
                'body' => $data['body'],
                'explanation' => $data['explanation'] ?? null,
                'image_path' => $data['image_path'] ?? $question?->image_path,
                'marks' => (int) ($data['marks'] ?? 1),
            ];

            if ($question) {
                $question->update($payload);
            } else {
                $question = PortalQuestion::query()->create($payload);
            }

            $this->syncQuestionOptions($question, $data['options'] ?? [], $data['correct_label'] ?? 'A');

            if ($question->pack_id) {
                $this->syncPackStats($question->pack);
            } elseif ($question->subject_id) {
                PortalExamPack::query()
                    ->where('subject_id', $question->subject_id)
                    ->each(fn (PortalExamPack $pack) => $this->syncPackStats($pack));
            }

            return $question->fresh(['options', 'subject']);
        });
    }

    /**
     * @param  array<int, array{label: string, body: string}>  $options
     */
    protected function syncQuestionOptions(PortalQuestion $question, array $options, string $correctLabel): void
    {
        $question->options()->delete();

        $sort = 0;
        foreach ($options as $opt) {
            $label = strtoupper(trim($opt['label'] ?? ''));
            $body = trim($opt['body'] ?? '');

            if ($label === '' || $body === '') {
                continue;
            }

            PortalQuestionOption::query()->create([
                'question_id' => $question->id,
                'label' => $label,
                'body' => $body,
                'is_correct' => $label === strtoupper($correctLabel),
                'sort_order' => $sort++,
            ]);
        }
    }

    public function availablePacksForUser(PortalUser $user, ?int $categoryId = null): Collection
    {
        $query = PortalExamPack::query()
            ->with(['category', 'subject'])
            ->where('is_published', true)
            ->where('exam_type', 'mock_exam');

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        return $query->orderBy('title')->get()->filter(fn (PortalExamPack $pack) => $pack->isScheduledOpen());
    }

    public function activeAttemptFor(PortalExamPack $pack, PortalUser $user): ?PortalExamAttempt
    {
        $inProgress = PortalExamAttempt::query()
            ->where('pack_id', $pack->id)
            ->where('user_id', $user->id)
            ->where('status', PortalExamAttemptStatus::InProgress)
            ->latest('started_at')
            ->first();

        if (! $inProgress) {
            return null;
        }

        if ($inProgress->practice_mode === PortalPracticeMode::Free) {
            return null;
        }

        if ($inProgress->isExpired()) {
            $this->submitAttempt($inProgress, auto: true);

            return null;
        }

        return $inProgress;
    }

    public function expireStaleAttemptsFor(PortalExamPack $pack, PortalUser $user): void
    {
        PortalExamAttempt::query()
            ->where('pack_id', $pack->id)
            ->where('user_id', $user->id)
            ->where('status', PortalExamAttemptStatus::InProgress)
            ->where('expires_at', '<', now())
            ->each(fn (PortalExamAttempt $attempt) => $this->submitAttempt($attempt, auto: true));
    }

    public function completedAttemptCount(PortalExamPack $pack, PortalUser $user): int
    {
        return PortalExamAttempt::query()
            ->where('pack_id', $pack->id)
            ->where('user_id', $user->id)
            ->whereIn('status', [
                PortalExamAttemptStatus::Submitted,
                PortalExamAttemptStatus::Flagged,
                PortalExamAttemptStatus::Expired,
            ])
            ->count();
    }

    public function effectiveMaxAttempts(PortalExamPack $pack): int
    {
        $configured = max(1, (int) $pack->max_attempts);

        if (! $pack->requires_entitlement) {
            return max($configured, 25);
        }

        return $configured;
    }

    public function effectiveRetakePeriodHours(PortalExamPack $pack): int
    {
        if (! $pack->requires_entitlement) {
            return 0;
        }

        return max(0, (int) $pack->retake_period_hours);
    }

    public function startAttempt(PortalExamPack $pack, PortalUser $user): PortalExamAttempt
    {
        if (! $pack->isScheduledOpen()) {
            throw new RuntimeException('This exam is not available right now.');
        }

        if (! app(PortalEntitlementService::class)->hasExamAccess($user, $pack)) {
            throw new RuntimeException('Payment required. Purchase access for this exam category before starting.');
        }

        app(PortalEntitlementService::class)->assertCanStartExam($user, $pack);

        $this->expireStaleAttemptsFor($pack, $user);

        if ($active = $this->activeAttemptFor($pack, $user)) {
            return $active;
        }

        $completedCount = $this->completedAttemptCount($pack, $user);
        $maxAttempts = $this->effectiveMaxAttempts($pack);

        if ($completedCount >= $maxAttempts) {
            $latest = PortalExamAttempt::query()
                ->where('pack_id', $pack->id)
                ->where('user_id', $user->id)
                ->latest('updated_at')
                ->first();

            throw new PortalExamMaxAttemptsReachedException(
                'Maximum attempts reached for this exam. View your latest result or contact an administrator.',
                $latest,
            );
        }

        $retakeHours = $this->effectiveRetakePeriodHours($pack);

        if ($retakeHours > 0 && $completedCount > 0) {
            $last = PortalExamAttempt::query()
                ->where('pack_id', $pack->id)
                ->where('user_id', $user->id)
                ->whereNotNull('submitted_at')
                ->latest('submitted_at')
                ->first();

            if ($last && $last->submitted_at->addHours($retakeHours)->isFuture()) {
                throw new RuntimeException('Retake period has not elapsed yet. Try again after '.$last->submitted_at->addHours($retakeHours)->diffForHumans().'.');
            }
        }

        $pool = $this->questionPoolForPack($pack);

        if ($pool->isEmpty()) {
            throw new RuntimeException('No questions available for this exam.');
        }

        $questionIds = $pool->pluck('id')->all();

        if ($pack->shuffle_questions) {
            shuffle($questionIds);
        }

        $serve = min($pack->effectiveQuestionCount(), count($questionIds));
        $questionIds = array_values(array_slice($questionIds, 0, $serve));

        $optionOrders = [];
        foreach ($questionIds as $qid) {
            $optionIds = PortalQuestionOption::query()
                ->where('question_id', $qid)
                ->orderBy('sort_order')
                ->pluck('id')
                ->all();

            if ($pack->shuffle_options) {
                shuffle($optionIds);
            }

            $optionOrders[(string) $qid] = $optionIds;
        }

        $started = now();

        return PortalExamAttempt::query()->create([
            'user_id' => $user->id,
            'pack_id' => $pack->id,
            'status' => PortalExamAttemptStatus::InProgress,
            'started_at' => $started,
            'expires_at' => $started->copy()->addMinutes($pack->duration_minutes),
            'question_ids' => $questionIds,
            'option_orders' => $optionOrders,
        ]);
    }

    public function questionsForAttempt(PortalExamAttempt $attempt): Collection
    {
        $pack = $attempt->pack;
        $questions = PortalQuestion::query()
            ->with('options')
            ->whereIn('id', $attempt->question_ids ?? [])
            ->get()
            ->keyBy('id');

        return collect($attempt->question_ids)
            ->map(function ($id) use ($questions, $attempt, $pack) {
                $question = $questions->get($id);
                if (! $question) {
                    return null;
                }

                $order = $attempt->option_orders[(string) $id] ?? $question->options->pluck('id')->all();
                $optionsById = $question->options->keyBy('id');
                $displayOptions = collect($order)
                    ->map(fn ($oid) => $optionsById->get($oid))
                    ->filter()
                    ->values();

                $question->setRelation('displayOptions', $displayOptions);

                return $question;
            })
            ->filter()
            ->values();
    }

    public function saveAnswer(PortalExamAttempt $attempt, int $questionId, ?int $optionId): void
    {
        abort_unless($attempt->status === PortalExamAttemptStatus::InProgress, 422);

        if ($attempt->isExpired()) {
            $this->submitAttempt($attempt, auto: true);

            return;
        }

        abort_unless(in_array($questionId, $attempt->question_ids ?? [], true), 422);

        PortalExamAnswer::query()->updateOrCreate(
            ['attempt_id' => $attempt->id, 'question_id' => $questionId],
            ['selected_option_id' => $optionId]
        );
    }

    public function recordViolation(PortalExamAttempt $attempt, string $type): array
    {
        if ($attempt->status !== PortalExamAttemptStatus::InProgress) {
            return ['warnings' => $attempt->warning_count, 'auto_submitted' => false];
        }

        $meta = $attempt->meta ?? [];
        $violations = $meta['violations'] ?? [];
        $violations[] = ['type' => $type, 'at' => now()->toIso8601String()];
        $meta['violations'] = $violations;

        $attempt->increment('warning_count');
        $attempt->update(['meta' => $meta]);
        $attempt = $attempt->fresh();
        $pack = $attempt->pack;

        $autoSubmitted = false;
        if ($pack->auto_submit_on_warnings && $attempt->warning_count >= $pack->warning_limit) {
            $this->submitAttempt($attempt, auto: true, flagged: true);
            $autoSubmitted = true;
        }

        return [
            'warnings' => $attempt->warning_count,
            'limit' => $pack->warning_limit,
            'auto_submitted' => $autoSubmitted,
        ];
    }

    public function submitAttempt(PortalExamAttempt $attempt, bool $auto = false, bool $flagged = false): PortalExamAttempt
    {
        return DB::connection('cbt_portal')->transaction(function () use ($attempt, $auto, $flagged) {
            $attempt = $attempt->fresh(['pack', 'answers']);

            if (! $attempt->status->isOpen() && $attempt->status !== PortalExamAttemptStatus::Flagged) {
                return $attempt;
            }

            $questions = PortalQuestion::query()
                ->with('options')
                ->whereIn('id', $attempt->question_ids ?? [])
                ->get()
                ->keyBy('id');

            $score = 0;
            $maxScore = 0;

            foreach ($attempt->question_ids ?? [] as $qid) {
                $question = $questions->get($qid);
                if (! $question) {
                    continue;
                }

                $maxScore += (int) $question->marks;
                $answer = $attempt->answers->firstWhere('question_id', $qid);
                $selected = $answer?->selected_option_id;
                $correctOption = $question->options->firstWhere('is_correct', true);
                $isCorrect = $correctOption && $selected && (int) $selected === (int) $correctOption->id;
                $marksAwarded = $isCorrect ? (int) $question->marks : 0;
                $score += $marksAwarded;

                PortalExamAnswer::query()->updateOrCreate(
                    ['attempt_id' => $attempt->id, 'question_id' => $qid],
                    [
                        'selected_option_id' => $selected,
                        'is_correct' => $isCorrect,
                        'marks_awarded' => $marksAwarded,
                    ]
                );
            }

            $percentage = $maxScore > 0 ? round(($score / $maxScore) * 100, 2) : 0;
            $passed = $percentage >= ($attempt->pack->pass_mark ?? 50);

            $status = $flagged
                ? PortalExamAttemptStatus::Flagged
                : ($auto && $attempt->isExpired()
                    ? PortalExamAttemptStatus::Expired
                    : PortalExamAttemptStatus::Submitted);

            $timeSpent = $attempt->started_at
                ? (int) $attempt->started_at->diffInSeconds(now())
                : 0;

            $attempt->update([
                'submitted_at' => now(),
                'score' => $score,
                'max_score' => $maxScore,
                'percentage' => $percentage,
                'passed' => $passed,
                'time_spent_seconds' => $timeSpent,
                'status' => $status,
            ]);

            return app(PortalResultService::class)->finalizeAttempt($attempt->fresh(['pack', 'answers']));
        });
    }

    public function resultsForUser(PortalUser $user): LengthAwarePaginator
    {
        return app(PortalResultService::class)->resultsForUser($user);
    }
}
