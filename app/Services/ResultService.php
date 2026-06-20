<?php

namespace App\Services;

use App\Enums\ResultBatchStatus;
use App\Enums\StudentStatus;
use App\Models\ResultBatch;
use App\Models\ResultComment;
use App\Models\ResultScore;
use App\Models\ResultSummary;
use App\Models\School;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ResultService
{
    public function __construct(
        protected GradingCalculator $grading,
    ) {}

    public function paginateBatches(int $schoolId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = ResultBatch::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->with(['section.schoolClass', 'academicTerm.academicYear', 'submitter', 'approver']);

        if (! empty($filters['search'])) {
            $term = '%'.$filters['search'].'%';
            $query->where('title', 'ilike', $term);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['section_id'])) {
            $query->where('section_id', $filters['section_id']);
        }

        if (! empty($filters['term_id'])) {
            $query->where('academic_term_id', $filters['term_id']);
        }

        if (! empty($filters['teacher_section_ids'])) {
            $query->whereIn('section_id', $filters['teacher_section_ids']);
        }

        return $query->latest()->paginate($perPage);
    }

    public function findBatchByUuid(string $uuid, int $schoolId): ?ResultBatch
    {
        return ResultBatch::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('uuid', $uuid)
            ->with(['section.schoolClass', 'academicTerm.academicYear', 'comments.author'])
            ->first();
    }

    public function createBatch(School $school, array $data): ResultBatch
    {
        return ResultBatch::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'section_id' => $data['section_id'],
            'academic_term_id' => $data['academic_term_id'],
            'title' => $data['title'],
            'ca_max' => $data['ca_max'] ?? 40,
            'exam_max' => $data['exam_max'] ?? 60,
            'status' => ResultBatchStatus::Draft,
        ]);
    }

    public function updateBatch(ResultBatch $batch, array $data): ResultBatch
    {
        if ($batch->status !== ResultBatchStatus::Draft) {
            throw new \RuntimeException('Only draft result sheets can be edited.');
        }

        $batch->update([
            'section_id' => $data['section_id'],
            'academic_term_id' => $data['academic_term_id'],
            'title' => $data['title'],
            'ca_max' => $data['ca_max'] ?? $batch->ca_max,
            'exam_max' => $data['exam_max'] ?? $batch->exam_max,
        ]);

        return $batch->fresh(['section.schoolClass', 'academicTerm.academicYear']);
    }

    public function loadScoreGrid(ResultBatch $batch, ?User $user = null): array
    {
        $batch->load(['section.schoolClass', 'academicTerm']);
        $user ??= auth()->user();

        $students = Student::withoutGlobalScopes()
            ->where('school_id', $batch->school_id)
            ->where('section_id', $batch->section_id)
            ->where('status', StudentStatus::Active)
            ->orderBy('first_name')
            ->get();

        $classId = $batch->section->class_id;

        $subjectsForClass = fn () => Subject::withoutGlobalScopes()
            ->where('school_id', $batch->school_id)
            ->where('is_active', true)
            ->whereHas('schoolClasses', fn ($q) => $q->where('classes.id', $classId));

        $assignedIds = $batch->section->subjects()->pluck('subjects.id');

        $subjects = $assignedIds->isNotEmpty()
            ? $subjectsForClass()->whereIn('id', $assignedIds)->orderBy('name')->get()
            : collect();

        if ($subjects->isEmpty()) {
            $subjects = $subjectsForClass()->orderBy('name')->get();
        }

        $teacherSubjectIds = app(TeacherAssignmentService::class)
            ->subjectIdsForSection($user, $batch->section_id);

        if ($teacherSubjectIds !== null) {
            if ($teacherSubjectIds === []) {
                $subjects = collect();
            } else {
                $subjects = $subjects->whereIn('id', $teacherSubjectIds)->values();
            }
        }

        $existing = ResultScore::withoutGlobalScopes()
            ->where('result_batch_id', $batch->id)
            ->get()
            ->groupBy(fn ($s) => $s->student_id);

        $grid = [];
        foreach ($students as $student) {
            foreach ($subjects as $subject) {
                $score = $existing->get($student->id)?->firstWhere('subject_id', $subject->id);
                $grid[$student->uuid][$subject->id] = [
                    'ca' => $score?->ca_score !== null ? (string) $score->ca_score : '',
                    'exam' => $score?->exam_score !== null ? (string) $score->exam_score : '',
                ];
            }
        }

        return [
            'students' => $students,
            'subjects' => $subjects,
            'scores' => $grid,
        ];
    }

    public function saveScores(ResultBatch $batch, array $grid, int $userId): ResultBatch
    {
        if (! $batch->isEditable()) {
            throw new \RuntimeException('This result sheet is locked or no longer editable.');
        }

        $school = School::findOrFail($batch->school_id);
        $grading = $this->grading->gradingConfig($school);
        $students = Student::withoutGlobalScopes()
            ->where('section_id', $batch->section_id)
            ->get()
            ->keyBy('uuid');

        return DB::transaction(function () use ($batch, $grid, $userId, $grading, $students) {
            foreach ($grid as $studentUuid => $subjects) {
                $student = $students->get($studentUuid);
                if (! $student) {
                    continue;
                }

                foreach ($subjects as $subjectId => $cells) {
                    $ca = $cells['ca'] !== '' && $cells['ca'] !== null ? (float) $cells['ca'] : null;
                    $exam = $cells['exam'] !== '' && $cells['exam'] !== null ? (float) $cells['exam'] : null;

                    if ($ca !== null && ($ca < 0 || $ca > $batch->ca_max)) {
                        throw ValidationException::withMessages([
                            'scores' => ["CA score must be between 0 and {$batch->ca_max}."],
                        ]);
                    }

                    if ($exam !== null && ($exam < 0 || $exam > $batch->exam_max)) {
                        throw ValidationException::withMessages([
                            'scores' => ["Exam score must be between 0 and {$batch->exam_max}."],
                        ]);
                    }

                    if ($ca === null && $exam === null) {
                        ResultScore::withoutGlobalScopes()
                            ->where('result_batch_id', $batch->id)
                            ->where('student_id', $student->id)
                            ->where('subject_id', $subjectId)
                            ->delete();

                        continue;
                    }

                    $total = $this->grading->computeSubjectTotal($ca, $exam, $batch->ca_max, $batch->exam_max);
                    $pct = $this->grading->percentage($total, $batch->ca_max, $batch->exam_max);
                    $letter = $pct !== null ? $this->grading->letterGrade($pct, $grading) : null;
                    $gp = $letter ? $this->grading->gradePoint($letter, $grading) : null;

                    ResultScore::withoutGlobalScopes()->updateOrCreate(
                        [
                            'result_batch_id' => $batch->id,
                            'student_id' => $student->id,
                            'subject_id' => $subjectId,
                        ],
                        [
                            'school_id' => $batch->school_id,
                            'ca_score' => $ca,
                            'exam_score' => $exam,
                            'total_score' => $total,
                            'grade' => $letter,
                            'grade_point' => $gp,
                            'entered_by' => $userId,
                        ]
                    );
                }
            }

            $this->recalculateSummaries($batch->fresh(), $grading);
            $this->removeOrphanSummaries($batch->fresh());

            return $batch->fresh();
        });
    }

    protected function removeOrphanSummaries(ResultBatch $batch): void
    {
        $studentIdsWithScores = ResultScore::withoutGlobalScopes()
            ->where('result_batch_id', $batch->id)
            ->distinct()
            ->pluck('student_id');

        ResultSummary::withoutGlobalScopes()
            ->where('result_batch_id', $batch->id)
            ->whereNotIn('student_id', $studentIdsWithScores)
            ->delete();
    }

    public function recalculateSummaries(ResultBatch $batch, ?array $grading = null): void
    {
        $school = School::find($batch->school_id);
        $grading ??= $this->grading->gradingConfig($school);
        $maxPerSubject = $batch->ca_max + $batch->exam_max;

        $scores = ResultScore::withoutGlobalScopes()
            ->where('result_batch_id', $batch->id)
            ->whereNotNull('total_score')
            ->get()
            ->groupBy('student_id');

        $averages = [];

        foreach ($scores as $studentId => $rows) {
            $totalObtained = $rows->sum('total_score');
            $count = $rows->count();
            $totalPossible = $count * $maxPerSubject;
            $average = $totalPossible > 0 ? round(($totalObtained / $totalPossible) * 100, 2) : null;
            $gradePoints = $rows->pluck('grade_point')->filter()->all();
            $gpa = $this->grading->computeGpa($gradePoints);
            $overall = $average !== null ? $this->grading->overallGrade($average, $grading) : null;

            ResultSummary::withoutGlobalScopes()->updateOrCreate(
                ['result_batch_id' => $batch->id, 'student_id' => $studentId],
                [
                    'school_id' => $batch->school_id,
                    'total_obtained' => $totalObtained,
                    'total_possible' => $totalPossible,
                    'average' => $average,
                    'gpa' => $gpa,
                    'overall_grade' => $overall,
                ]
            );

            $averages[$studentId] = $average ?? 0;
        }

        $ordered = ResultSummary::withoutGlobalScopes()
            ->where('result_batch_id', $batch->id)
            ->orderByDesc('average')
            ->get();

        $position = 0;
        $lastAvg = null;
        foreach ($ordered as $index => $summary) {
            if ($lastAvg === null || $summary->average != $lastAvg) {
                $position = $index + 1;
            }
            $summary->update(['position' => $position]);
            $lastAvg = $summary->average;
        }
    }

    public function updateWorkflow(
        ResultBatch $batch,
        ResultBatchStatus $status,
        int $userId,
        ?string $comment = null,
        bool $lock = false,
    ): ResultBatch {
        return DB::transaction(function () use ($batch, $status, $userId, $comment, $lock) {
            $from = $batch->status;
            $payload = ['status' => $status];

            if ($status === ResultBatchStatus::Submitted) {
                $payload['submitted_by'] = $userId;
                $payload['submitted_at'] = now();
            }

            if ($status === ResultBatchStatus::Approved) {
                $payload['approved_by'] = $userId;
                $payload['approved_at'] = now();
                $payload['is_locked'] = $lock;
            }

            if ($status === ResultBatchStatus::Published) {
                $payload['is_published'] = true;
                $payload['published_at'] = now();
                $payload['is_locked'] = false;
                if ($batch->status !== ResultBatchStatus::Approved) {
                    $payload['approved_by'] = $userId;
                    $payload['approved_at'] = now();
                }
            }

            if ($status === ResultBatchStatus::Draft) {
                $payload['is_locked'] = false;
                $payload['is_published'] = false;
                $payload['published_at'] = null;
            }

            $batch->update($payload);

            if ($comment) {
                $this->addComment($batch, $userId, $comment, true, $from->value, $status->value);
            }

            return $batch->fresh(['section.schoolClass', 'academicTerm']);
        });
    }

    public function revokePublish(ResultBatch $batch, int $userId, ?string $comment = null): ResultBatch
    {
        return DB::transaction(function () use ($batch, $userId, $comment) {
            $from = $batch->status->value;

            $batch->update([
                'is_published' => false,
                'published_at' => null,
                'status' => ResultBatchStatus::Approved,
                'is_locked' => false,
            ]);

            if ($comment) {
                $this->addComment(
                    $batch,
                    $userId,
                    $comment,
                    true,
                    $from,
                    'approved',
                );
            }

            return $batch->fresh(['section.schoolClass', 'academicTerm', 'comments.author']);
        });
    }

    public function revokeApproval(ResultBatch $batch, int $userId, ?string $comment = null): ResultBatch
    {
        return DB::transaction(function () use ($batch, $userId, $comment) {
            $batch->refresh();

            if ($batch->canRevokePublish()) {
                $this->revokePublish(
                    $batch,
                    $userId,
                    'Publication revoked automatically before approval withdrawal.',
                );
                $batch->refresh();
            } elseif ($batch->status === ResultBatchStatus::Published) {
                $batch->update([
                    'is_published' => false,
                    'published_at' => null,
                    'status' => ResultBatchStatus::Approved,
                    'is_locked' => false,
                ]);
                $batch->refresh();
            }

            abort_unless($batch->isInternallyApproved(), 422, 'This result is not internally approved.');

            $from = $batch->status->value;

            $batch->update([
                'status' => ResultBatchStatus::Submitted,
                'is_locked' => false,
                'approved_by' => null,
                'approved_at' => null,
            ]);

            $note = $comment ?: 'Principal approval revoked — awaiting approval again.';
            $this->addComment($batch, $userId, $note, true, $from, ResultBatchStatus::Submitted->value);

            return $batch->fresh(['section.schoolClass', 'academicTerm', 'comments.author']);
        });
    }

    public function setLocked(ResultBatch $batch, bool $locked, int $userId, ?string $comment = null): ResultBatch
    {
        $batch->update(['is_locked' => $locked]);

        if ($comment) {
            $this->addComment(
                $batch,
                $userId,
                $comment,
                true,
                null,
                $locked ? 'locked' : 'unlocked',
            );
        }

        return $batch->fresh(['section.schoolClass', 'academicTerm', 'comments.author']);
    }

    /**
     * @param  list<string>  $uuids
     * @return array{processed: int, skipped: int}
     */
    public function bulkPublish(int $schoolId, array $uuids, int $userId): array
    {
        return $this->bulkProcess($schoolId, $uuids, function (ResultBatch $batch) use ($userId) {
            if (! $batch->canPublish()) {
                return false;
            }

            $this->updateWorkflow($batch, ResultBatchStatus::Published, $userId, 'Bulk published.');

            return true;
        }, fn ($user, ResultBatch $batch) => $user->can('manage', $batch));
    }

    /**
     * @param  list<string>  $uuids
     * @return array{processed: int, skipped: int}
     */
    public function bulkLock(int $schoolId, array $uuids, int $userId, bool $locked): array
    {
        return $this->bulkProcess($schoolId, $uuids, function (ResultBatch $batch) use ($userId, $locked) {
            if ($batch->is_locked === $locked) {
                return false;
            }

            $note = $locked
                ? ($batch->is_published ? 'Bulk locked (scores frozen, still published).' : 'Bulk locked.')
                : 'Bulk unlocked.';

            $this->setLocked($batch, $locked, $userId, $note);

            return true;
        }, fn ($user, ResultBatch $batch) => $user->can('manage', $batch));
    }

    /**
     * @param  list<string>  $uuids
     * @return array{processed: int, skipped: int}
     */
    public function bulkApprove(int $schoolId, array $uuids, int $userId, bool $lock = true): array
    {
        return $this->bulkProcess($schoolId, $uuids, function (ResultBatch $batch) use ($userId, $lock) {
            if ($batch->status !== ResultBatchStatus::Submitted) {
                return false;
            }

            $this->updateWorkflow($batch, ResultBatchStatus::Approved, $userId, 'Bulk approved.', $lock);

            return true;
        }, fn ($user, ResultBatch $batch) => $user->can('approve', $batch));
    }

    /**
     * @param  list<string>  $uuids
     * @return array{processed: int, skipped: int}
     */
    public function bulkReturnToDraft(int $schoolId, array $uuids, int $userId): array
    {
        return $this->bulkProcess($schoolId, $uuids, function (ResultBatch $batch) use ($userId) {
            if ($batch->status === ResultBatchStatus::Draft) {
                return false;
            }

            $this->updateWorkflow($batch, ResultBatchStatus::Draft, $userId, 'Bulk returned to draft.');

            return true;
        }, fn ($user, ResultBatch $batch) => $user->can('manage', $batch) || $user->can('approve', $batch));
    }

    /**
     * @param  list<string>  $uuids
     * @param  callable(ResultBatch): bool  $action
     * @param  callable(\App\Models\User, ResultBatch): bool  $canRun
     * @return array{processed: int, skipped: int}
     */
    protected function bulkProcess(int $schoolId, array $uuids, callable $action, callable $canRun): array
    {
        $processed = 0;
        $skipped = 0;

        $batches = ResultBatch::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->whereIn('uuid', $uuids)
            ->get();

        foreach ($batches as $batch) {
            $user = auth()->user();
            if (! $user || ! $canRun($user, $batch)) {
                $skipped++;

                continue;
            }

            if ($action($batch)) {
                $processed++;
            } else {
                $skipped++;
            }
        }

        return ['processed' => $processed, 'skipped' => $skipped];
    }

    public function updateSummaryComments(ResultBatch $batch, int $studentId, ?string $teacher, ?string $principal): void
    {
        ResultSummary::withoutGlobalScopes()
            ->where('result_batch_id', $batch->id)
            ->where('student_id', $studentId)
            ->update([
                'teacher_comment' => $teacher,
                'principal_comment' => $principal,
            ]);
    }

    public function addComment(ResultBatch $batch, int $userId, string $body, bool $internal = true, ?string $from = null, ?string $to = null): ResultComment
    {
        return ResultComment::withoutGlobalScopes()->create([
            'school_id' => $batch->school_id,
            'result_batch_id' => $batch->id,
            'user_id' => $userId,
            'body' => $body,
            'is_internal' => $internal,
            'workflow_from' => $from,
            'workflow_to' => $to,
        ]);
    }

    public function broadsheetData(ResultBatch $batch): Collection
    {
        $batch->load(['section.schoolClass', 'academicTerm.academicYear']);

        $subjects = ResultScore::withoutGlobalScopes()
            ->where('result_batch_id', $batch->id)
            ->with('subject')
            ->get()
            ->pluck('subject')
            ->unique('id')
            ->sortBy('name')
            ->values();

        $summaries = ResultSummary::withoutGlobalScopes()
            ->where('result_batch_id', $batch->id)
            ->with('student')
            ->orderBy('position')
            ->get()
            ->keyBy('student_id');

        $scores = ResultScore::withoutGlobalScopes()
            ->where('result_batch_id', $batch->id)
            ->get()
            ->groupBy('student_id')
            ->map(fn ($rows) => $rows->keyBy('subject_id'));

        return $summaries->map(function (ResultSummary $summary) use ($subjects, $scores) {
            $studentScores = $scores->get($summary->student_id);
            $subjectScores = [];
            foreach ($subjects as $subject) {
                $subjectScores[$subject->id] = $studentScores?->get($subject->id);
            }

            return [
                'summary' => $summary,
                'student' => $summary->student,
                'subjects' => $subjects,
                'scores' => $subjectScores,
            ];
        })->values();
    }

    public function analytics(ResultBatch $batch): array
    {
        $summaries = ResultSummary::withoutGlobalScopes()
            ->where('result_batch_id', $batch->id)
            ->whereNotNull('average')
            ->get();

        $gradeDist = $summaries->groupBy('overall_grade')->map->count()->sortKeys();

        $subjectRows = ResultScore::withoutGlobalScopes()
            ->where('result_batch_id', $batch->id)
            ->whereNotNull('total_score')
            ->with('subject')
            ->get()
            ->groupBy('subject_id');

        $subjectLabels = [];
        $subjectValues = [];
        foreach ($subjectRows as $subjectId => $rows) {
            $name = $rows->first()->subject?->name ?? "Subject {$subjectId}";
            $subjectLabels[] = $name;
            $subjectValues[] = round($rows->avg(fn ($r) => $r->total_score), 2);
        }

        return [
            'class_average' => round($summaries->avg('average') ?? 0, 2),
            'highest' => round($summaries->max('average') ?? 0, 2),
            'lowest' => round($summaries->min('average') ?? 0, 2),
            'pass_count' => $summaries->filter(fn ($s) => ($s->average ?? 0) >= 40)->count(),
            'total_students' => $summaries->count(),
            'grade_labels' => $gradeDist->keys()->values()->all(),
            'grade_values' => $gradeDist->values()->all(),
            'subject_labels' => $subjectLabels,
            'subject_values' => $subjectValues,
        ];
    }

    /**
     * Section IDs where this student has been placed (current + promotion history).
     *
     * @return list<int>
     */
    public function sectionIdsWithResultHistory(Student $student): array
    {
        $student->loadMissing('promotions');

        return collect([$student->section_id])
            ->merge($student->promotions->pluck('from_section_id'))
            ->merge($student->promotions->pluck('to_section_id'))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /** @return Collection<int, Section> */
    public function classSectionOptionsForStudent(Student $student): Collection
    {
        $sectionIds = $this->sectionIdsWithResultHistory($student);

        if ($sectionIds === []) {
            return collect();
        }

        $sections = Section::withoutGlobalScopes()
            ->where('school_id', $student->school_id)
            ->whereIn('id', $sectionIds)
            ->with('schoolClass')
            ->get();

        $classOrder = app(AcademicService::class)
            ->orderedClassesForSchool($student->school_id)
            ->pluck('id')
            ->flip();

        return $sections
            ->sortBy(fn (Section $section) => [
                $classOrder[$section->class_id] ?? PHP_INT_MAX,
                $section->name,
            ])
            ->values();
    }

    public function publishedForStudent(Student $student, ?int $sectionId = null): Collection
    {
        $sectionIds = $this->sectionIdsWithResultHistory($student);

        if ($sectionIds === []) {
            return collect();
        }

        if ($sectionId !== null) {
            if (! in_array($sectionId, $sectionIds, true)) {
                return collect();
            }

            $sectionIds = [$sectionId];
        }

        return ResultBatch::withoutGlobalScopes()
            ->where('school_id', $student->school_id)
            ->whereIn('section_id', $sectionIds)
            ->where('is_published', true)
            ->whereHas('summaries', fn ($query) => $query->where('student_id', $student->id))
            ->with(['academicTerm', 'section.schoolClass'])
            ->latest('published_at')
            ->get();
    }

    public function publishedForParent(int $parentId): Collection
    {
        $sectionIds = Student::withoutGlobalScopes()
            ->where('parent_id', $parentId)
            ->whereNotNull('section_id')
            ->pluck('section_id')
            ->unique();

        if ($sectionIds->isEmpty()) {
            return collect();
        }

        return ResultBatch::withoutGlobalScopes()
            ->whereIn('section_id', $sectionIds)
            ->where('is_published', true)
            ->with(['academicTerm', 'section.schoolClass'])
            ->latest('published_at')
            ->get();
    }

    public function studentReportData(ResultBatch $batch, Student $student): ?array
    {
        $summary = ResultSummary::withoutGlobalScopes()
            ->where('result_batch_id', $batch->id)
            ->where('student_id', $student->id)
            ->first();

        if (! $summary) {
            return null;
        }

        $scores = ResultScore::withoutGlobalScopes()
            ->where('result_batch_id', $batch->id)
            ->where('student_id', $student->id)
            ->with('subject')
            ->get();

        return [
            'batch' => $batch->load(['section.schoolClass', 'academicTerm.academicYear']),
            'student' => $student,
            'summary' => $summary,
            'scores' => $scores,
            'school' => School::find($batch->school_id),
        ];
    }
}
