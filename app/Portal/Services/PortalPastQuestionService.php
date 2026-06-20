<?php

namespace App\Portal\Services;

use App\Portal\Enums\PortalExamAttemptStatus;
use App\Portal\Enums\PortalExamType;
use App\Portal\Enums\PortalPracticeMode;
use App\Portal\Models\PortalExamAttempt;
use App\Portal\Models\PortalExamPack;
use App\Portal\Models\PortalExamSubject;
use App\Portal\Models\PortalQuestion;
use App\Portal\Models\PortalUser;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use RuntimeException;

class PortalPastQuestionService
{
    public function __construct(
        protected PortalCbtExamService $exams,
        protected PortalEntitlementService $entitlements,
    ) {}

    /**
     * Exam types that this simple year + subject manager supports.
     *
     * @return list<PortalExamType>
     */
    public function manageableTypes(): array
    {
        return PortalExamType::pastQuestionTypes();
    }

    public function defaultCatalogYear(PortalExamType $type = PortalExamType::Jamb): int
    {
        $years = $this->availableYears($type);

        return $years[0] ?? (int) date('Y');
    }

    /**
     * @return list<int>
     */
    public function availableYears(PortalExamType $type = PortalExamType::Jamb): array
    {
        $years = $this->catalogPacksQuery($type)
            ->get()
            ->map(fn (PortalExamPack $pack) => $pack->effectiveYear())
            ->filter()
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        if ($years !== []) {
            return array_map('intval', $years);
        }

        $latest = (int) date('Y');
        $first = (int) config('cbt_portal.jamb.first_year', 2015);

        return range($latest, $first);
    }

    public function ensureJambPack(int $year, int $subjectId): PortalExamPack
    {
        return $this->ensurePack(PortalExamType::Jamb, $year, $subjectId);
    }

    public function ensurePack(PortalExamType $type, int $year, int $subjectId): PortalExamPack
    {
        $subject = PortalExamSubject::query()->findOrFail($subjectId);
        $meta = $this->packMetaForType($type);
        $slug = "{$meta['slug_prefix']}-{$year}-".Str::slug($subject->name);

        $pack = PortalExamPack::query()->firstOrCreate(
            ['slug' => $slug],
            [
                'subject_id' => $subjectId,
                'exam_type' => $type,
                'title' => "{$meta['label']} {$year} — {$subject->name}",
                'description' => "{$meta['label']} past questions for {$year}.",
                'year' => $year,
                'duration_minutes' => $meta['duration'],
                'is_published' => true,
                'requires_entitlement' => true,
                'shuffle_questions' => true,
                'shuffle_options' => true,
                'require_fullscreen' => false,
                'warning_limit' => 5,
                'max_attempts' => 99,
            ]
        );

        $this->exams->syncPackStats($pack->fresh());

        return $pack->fresh(['subject']);
    }

    /**
     * @return array{slug_prefix: string, label: string, duration: int}
     */
    protected function packMetaForType(PortalExamType $type): array
    {
        return match ($type) {
            PortalExamType::PostUtme => [
                'slug_prefix' => 'post-utme',
                'label' => 'Post-UTME',
                'duration' => (int) config('cbt_portal.post_utme.timed_duration_minutes', 60),
            ],
            PortalExamType::Scholarship => [
                'slug_prefix' => 'scholarship',
                'label' => 'Scholarship',
                'duration' => (int) config('cbt_portal.jamb.timed_duration_minutes', 120),
            ],
            PortalExamType::Neco => [
                'slug_prefix' => 'neco',
                'label' => 'NECO',
                'duration' => (int) config('cbt_portal.jamb.timed_duration_minutes', 120),
            ],
            PortalExamType::Waec => [
                'slug_prefix' => 'waec',
                'label' => 'WAEC',
                'duration' => (int) config('cbt_portal.jamb.timed_duration_minutes', 120),
            ],
            default => [
                'slug_prefix' => 'jamb',
                'label' => 'JAMB',
                'duration' => (int) config('cbt_portal.jamb.timed_duration_minutes', 120),
            ],
        };
    }

    public function paginatePastQuestions(PortalExamType $type, int $year, ?int $subjectId = null, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = PortalQuestion::query()
            ->with(['subject', 'pack', 'options'])
            ->whereHas('pack', fn ($q) => $q->where('exam_type', $type)->where('year', $year));

        if ($subjectId) {
            $query->where('subject_id', $subjectId);
        }

        if (! empty($filters['search'])) {
            $query->where('body', 'ilike', '%'.$filters['search'].'%');
        }

        return $query->orderBy('sort_order')->latest('id')->paginate($perPage);
    }

    public function savePastQuestion(PortalExamType $type, int $year, array $data, ?PortalQuestion $question = null): PortalQuestion
    {
        $pack = $this->ensurePack($type, $year, (int) $data['subject_id']);

        return $this->exams->saveQuestion(array_merge($data, [
            'pack_id' => $pack->id,
        ]), $question);
    }

    /**
     * All matching questions (unpaginated) for export.
     *
     * @return Collection<int, PortalQuestion>
     */
    public function questionsForExport(PortalExamType $type, int $year, ?int $subjectId = null): Collection
    {
        $query = PortalQuestion::query()
            ->with('options')
            ->whereHas('pack', fn ($q) => $q->where('exam_type', $type)->where('year', $year));

        if ($subjectId) {
            $query->where('subject_id', $subjectId);
        }

        return $query->orderBy('sort_order')->orderBy('id')->get();
    }

    /**
     * @return Collection<int, PortalExamPack>
     */
    public function publishedPacks(?int $year = null, ?int $subjectId = null, PortalExamType $type = PortalExamType::Jamb): Collection
    {
        $packs = $this->catalogPacksQuery($type, $subjectId)->get();

        if ($year) {
            $packs = $packs->filter(fn (PortalExamPack $pack) => $pack->effectiveYear() === $year);
        }

        return $packs
            ->sortByDesc(fn (PortalExamPack $pack) => $pack->effectiveYear() ?? 0)
            ->sortBy('title')
            ->values();
    }

    /**
     * Published past-question packs plus mock exams from the matching category.
     *
     * @return \Illuminate\Database\Eloquent\Builder<PortalExamPack>
     */
    protected function catalogPacksQuery(PortalExamType $type, ?int $subjectId = null): \Illuminate\Database\Eloquent\Builder
    {
        $category = $this->entitlements->mockCategoryForPastExamType($type);

        return PortalExamPack::query()
            ->with(['subject', 'category'])
            ->where('is_published', true)
            ->where('question_count', '>', 0)
            ->when($subjectId, fn ($query) => $query->where('subject_id', $subjectId))
            ->where(function ($query) use ($type, $category) {
                $query->where('exam_type', $type);

                if ($category) {
                    $query->orWhere(function ($query) use ($category) {
                        $query->where('exam_type', PortalExamType::Mock)
                            ->where('category_id', $category->id);
                    });
                }
            });
    }

    /**
     * @return Collection<int, PortalQuestion>
     */
    public function studyQuestionsForPack(PortalExamPack $pack, PortalUser $user): Collection
    {
        $pastType = $this->entitlements->pastExamTypeForPack($pack);
        abort_unless($pastType !== null, 422, 'Not a past question pack.');

        if (! $this->entitlements->hasPastQuestionAccess($user, $pastType)) {
            throw new RuntimeException('Subscribe to '.$pastType->label().' past questions to view answers and study materials.');
        }

        $questions = $this->exams->questionPoolForPack($pack->fresh())
            ->load(['options' => fn ($q) => $q->orderBy('sort_order')]);

        return $questions->each(function (PortalQuestion $question) {
            $question->setRelation('displayOptions', $question->options);
        });
    }

    public function startPractice(PortalExamPack $pack, PortalUser $user, PortalPracticeMode $mode): PortalExamAttempt
    {
        $pastType = $this->entitlements->pastExamTypeForPack($pack);
        abort_unless($pastType !== null, 422, 'Not a past question pack.');

        if (! $this->entitlements->hasPastQuestionAccess($user, $pastType)) {
            throw new RuntimeException('Subscribe on the billing page to study '.$pastType->label().' past questions.');
        }

        if ($mode === PortalPracticeMode::Free) {
            return $this->startFreePractice($pack, $user);
        }

        $attempt = $this->exams->startAttempt($pack, $user);
        $attempt->update([
            'practice_mode' => PortalPracticeMode::Timed->value,
            'meta' => array_merge($attempt->meta ?? [], ['practice_mode' => PortalPracticeMode::Timed->value]),
        ]);

        return $attempt->fresh();
    }

    protected function startFreePractice(PortalExamPack $pack, PortalUser $user): PortalExamAttempt
    {
        $inProgress = PortalExamAttempt::query()
            ->where('pack_id', $pack->id)
            ->where('user_id', $user->id)
            ->where('practice_mode', PortalPracticeMode::Free)
            ->where('status', PortalExamAttemptStatus::InProgress)
            ->first();

        if ($inProgress) {
            return $inProgress;
        }

        $pool = $this->exams->questionPoolForPack($pack);

        if ($pool->isEmpty()) {
            throw new RuntimeException('No questions available for this past paper.');
        }

        $questionIds = $pool->pluck('id')->all();

        if ($pack->shuffle_questions) {
            shuffle($questionIds);
        }

        $optionOrders = [];
        foreach ($questionIds as $qid) {
            $optionOrders[(string) $qid] = \App\Portal\Models\PortalQuestionOption::query()
                ->where('question_id', $qid)
                ->orderBy('sort_order')
                ->pluck('id')
                ->all();
        }

        return PortalExamAttempt::query()->create([
            'user_id' => $user->id,
            'pack_id' => $pack->id,
            'status' => PortalExamAttemptStatus::InProgress,
            'practice_mode' => PortalPracticeMode::Free,
            'started_at' => now(),
            'question_ids' => $questionIds,
            'option_orders' => $optionOrders,
            'meta' => ['practice_mode' => PortalPracticeMode::Free->value],
        ]);
    }

    public function completeFreePractice(PortalExamAttempt $attempt): PortalExamAttempt
    {
        abort_unless($attempt->practice_mode === PortalPracticeMode::Free, 422);

        return app(PortalCbtExamService::class)->submitAttempt($attempt);
    }

    /**
     * @return list<array{rank: int, name: string, score: int, max_score: int, percentage: float, submitted_at: string|null}>
     */
    public function leaderboard(PortalExamPack $pack, int $limit = 10): array
    {
        return PortalExamAttempt::query()
            ->with('user')
            ->where('pack_id', $pack->id)
            ->where('practice_mode', PortalPracticeMode::Timed)
            ->whereIn('status', [
                PortalExamAttemptStatus::Submitted,
                PortalExamAttemptStatus::Flagged,
                PortalExamAttemptStatus::Expired,
            ])
            ->orderByDesc('score')
            ->orderByDesc('percentage')
            ->limit($limit)
            ->get()
            ->values()
            ->map(fn (PortalExamAttempt $a, int $i) => [
                'rank' => $i + 1,
                'name' => $a->user->name,
                'score' => $a->score,
                'max_score' => $a->max_score,
                'percentage' => (float) $a->percentage,
                'submitted_at' => $a->submitted_at?->format('M j, Y H:i'),
            ])
            ->all();
    }
}
