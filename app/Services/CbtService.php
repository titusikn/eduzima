<?php

namespace App\Services;

use App\Enums\ExamAttemptStatus;
use App\Enums\QuestionType;
use App\Enums\StudyMaterialType;
use App\Models\CbtExam;
use App\Models\CbtExamAttempt;
use App\Models\CbtExamAttemptAnswer;
use App\Models\LearningAssignment;
use App\Models\LearningSubmission;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\School;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudyMaterial;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class CbtService
{
    public function overview(int $schoolId): array
    {
        return [
            'banks' => QuestionBank::withoutGlobalScopes()->where('school_id', $schoolId)->count(),
            'exams' => CbtExam::withoutGlobalScopes()->where('school_id', $schoolId)->count(),
            'materials' => StudyMaterial::withoutGlobalScopes()->where('school_id', $schoolId)->count(),
            'attempts' => CbtExamAttempt::whereHas('exam', fn ($q) => $q->where('school_id', $schoolId))->count(),
            'assignments' => LearningAssignment::withoutGlobalScopes()->where('school_id', $schoolId)->count(),
        ];
    }

    public function examAnalytics(CbtExam $exam): array
    {
        $attempts = CbtExamAttempt::where('cbt_exam_id', $exam->id)
            ->where('status', ExamAttemptStatus::Submitted)
            ->get();
        $studentAttempts = $this->attemptedStudentsForExam($exam);

        return [
            'attempts' => $attempts->count(),
            'average' => round((float) $attempts->avg('percentage'), 1),
            'highest' => round((float) $attempts->max('percentage'), 1),
            'lowest' => round((float) $attempts->min('percentage'), 1),
            'passed' => $attempts->filter(fn ($a) => $a->percentage >= $exam->pass_percentage)->count(),
            'flagged' => CbtExamAttempt::where('cbt_exam_id', $exam->id)->where('status', ExamAttemptStatus::Flagged)->count(),
            'students' => $studentAttempts->values()->all(),
        ];
    }

    public function attemptedStudentsForExam(CbtExam $exam): Collection
    {
        return CbtExamAttempt::where('cbt_exam_id', $exam->id)
            ->whereIn('status', [ExamAttemptStatus::Submitted, ExamAttemptStatus::Flagged])
            ->with(['student.section.schoolClass'])
            ->orderByDesc('submitted_at')
            ->orderByDesc('updated_at')
            ->get()
            ->map(fn (CbtExamAttempt $attempt) => [
                'student_name' => $attempt->student?->fullName() ?: 'Unknown student',
                'admission_number' => $attempt->student?->admission_number ?: '—',
                'section' => trim((string) (($attempt->student?->section?->schoolClass?->name ?? '').' — '.($attempt->student?->section?->name ?? '')), " —") ?: '—',
                'score' => $attempt->score !== null ? (string) $attempt->score : '—',
                'max_score' => $attempt->max_score !== null ? (string) $attempt->max_score : '—',
                'percentage' => $attempt->percentage !== null ? (string) $attempt->percentage : '—',
                'status' => $attempt->status->label(),
                'submitted_at' => $attempt->submitted_at?->format('M d, Y H:i') ?? '—',
            ]);
    }

    public function attemptedStudentsExportFilename(CbtExam $exam): string
    {
        return 'exam-attempts-'.Str::slug($exam->title).'.csv';
    }

    public function paginateBanks(int $schoolId, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = QuestionBank::withoutGlobalScopes()
            ->withTrashed()
            ->where('school_id', $schoolId)
            ->withCount('questions')
            ->with('subject');

        if (! empty($filters['search'])) {
            $query->where('name', 'ilike', '%'.$filters['search'].'%');
        }

        return $query->orderBy('name')->paginate($perPage);
    }

    public function saveBank(School $school, array $data, ?QuestionBank $bank = null, ?User $user = null): QuestionBank
    {
        $payload = [
            'school_id' => $school->id,
            'subject_id' => $data['subject_id'] ?: null,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'is_active' => $data['is_active'] ?? true,
            'created_by' => $user?->id,
        ];

        if ($bank) {
            $bank->update($payload);

            return $bank->fresh();
        }

        return QuestionBank::withoutGlobalScopes()->create($payload);
    }

    public function saveQuestion(QuestionBank $bank, array $data, ?Question $question = null): Question
    {
        $options = $this->normalizeOptions($data['options'] ?? [], $data['type']);
        $correct = $this->normalizeCorrect($data['correct_answer'] ?? '', $data['type'], $options);

        $payload = [
            'stem' => $data['stem'],
            'type' => $data['type'],
            'options' => $options,
            'correct_answer' => $correct,
            'marks' => $data['marks'] ?? 1,
            'explanation' => $data['explanation'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ];

        if ($question) {
            $question->update($payload);

            return $question->fresh();
        }

        return $bank->questions()->create($payload);
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{imported:int, skipped:int}
     */
    public function importQuestions(QuestionBank $bank, array $rows): array
    {
        $imported = 0;
        $skipped = 0;

        foreach ($rows as $row) {
            $stem = trim((string) ($row['stem'] ?? ''));
            if ($stem === '') {
                $skipped++;
                continue;
            }

            $type = strtolower((string) ($row['type'] ?? QuestionType::Mcq->value));
            if (! in_array($type, array_column(QuestionType::cases(), 'value'), true)) {
                $type = QuestionType::Mcq->value;
            }

            $options = $row['options'] ?? '';
            if (is_string($options) && str_contains($options, '|')) {
                $options = str_replace('|', "\n", $options);
            }

            $correct = trim((string) ($row['correct_answer'] ?? ''));
            if ($correct === '') {
                $skipped++;
                continue;
            }

            $marks = (float) ($row['marks'] ?? 1);
            if ($marks <= 0) {
                $marks = 1;
            }

            $this->saveQuestion($bank, [
                'stem' => $stem,
                'type' => $type,
                'options' => $options,
                'correct_answer' => $correct,
                'marks' => $marks,
                'explanation' => $row['explanation'] ?? null,
            ]);
            $imported++;
        }

        return ['imported' => $imported, 'skipped' => $skipped];
    }

    public function paginateExams(int $schoolId, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = CbtExam::withoutGlobalScopes()
            ->withTrashed()
            ->where('school_id', $schoolId)
            ->with(['section.schoolClass', 'subject', 'questionBank']);

        if (! empty($filters['section_id'])) {
            $query->where('section_id', $filters['section_id']);
        }

        return $query->latest()->paginate($perPage);
    }

    public function saveExam(School $school, array $data, ?CbtExam $exam = null): CbtExam
    {
        $payload = [
            'school_id' => $school->id,
            'question_bank_id' => $data['question_bank_id'],
            'section_id' => $data['section_id'],
            'subject_id' => $data['subject_id'] ?: null,
            'teacher_id' => $data['teacher_id'] ?: null,
            'title' => $data['title'],
            'instructions' => $data['instructions'] ?? null,
            'duration_minutes' => (int) $data['duration_minutes'],
            'starts_at' => ! empty($data['starts_at']) ? $data['starts_at'] : null,
            'ends_at' => ! empty($data['ends_at']) ? $data['ends_at'] : null,
            'questions_count' => ! empty($data['questions_count']) ? (int) $data['questions_count'] : null,
            'randomize_questions' => $data['randomize_questions'] ?? true,
            'randomize_options' => $data['randomize_options'] ?? true,
            'auto_grade' => $data['auto_grade'] ?? true,
            'show_results' => $data['show_results'] ?? true,
            'max_attempts' => (int) ($data['max_attempts'] ?? 1),
            'anti_cheat_enabled' => $data['anti_cheat_enabled'] ?? true,
            'max_tab_switches' => (int) ($data['max_tab_switches'] ?? 3),
            'pass_percentage' => $data['pass_percentage'] ?? 50,
            'is_published' => $data['is_published'] ?? false,
        ];

        if ($exam) {
            $exam->update($payload);

            return $exam->fresh();
        }

        return CbtExam::withoutGlobalScopes()->create($payload);
    }

    public function startAttempt(CbtExam $exam, Student $student): CbtExamAttempt
    {
        if (! $exam->isScheduledOpen()) {
            throw new RuntimeException('This exam is not available right now.');
        }

        abort_unless($student->section_id === $exam->section_id, 403, 'Exam is not for your class.');

        $attemptCount = CbtExamAttempt::where('cbt_exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->whereIn('status', [ExamAttemptStatus::Submitted, ExamAttemptStatus::Flagged])
            ->count();

        $inProgress = CbtExamAttempt::where('cbt_exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->where('status', ExamAttemptStatus::InProgress)
            ->first();

        if ($inProgress) {
            if ($inProgress->isExpired()) {
                $this->submitAttempt($inProgress->fresh(), auto: true);
                $inProgress = null;
                $attemptCount = CbtExamAttempt::where('cbt_exam_id', $exam->id)
                    ->where('student_id', $student->id)
                    ->whereIn('status', [ExamAttemptStatus::Submitted, ExamAttemptStatus::Flagged, ExamAttemptStatus::Expired])
                    ->count();
            } else {
                return $inProgress;
            }
        }

        if ($attemptCount >= max(1, (int) $exam->max_attempts)) {
            throw new RuntimeException('Maximum attempts reached for this exam.');
        }

        $questionIds = $this->pickQuestionIds($exam);

        if ($questionIds === []) {
            throw new RuntimeException('No questions available in the question bank.');
        }

        $started = now();

        return CbtExamAttempt::create([
            'cbt_exam_id' => $exam->id,
            'student_id' => $student->id,
            'question_ids' => $questionIds,
            'started_at' => $started,
            'expires_at' => $started->copy()->addMinutes($exam->duration_minutes),
            'status' => ExamAttemptStatus::InProgress,
        ]);
    }

    public function pickQuestionIds(CbtExam $exam): array
    {
        $pool = Question::where('question_bank_id', $exam->question_bank_id)->pluck('id')->all();

        if ($exam->randomize_questions) {
            shuffle($pool);
        }

        $count = $exam->questions_count ? min($exam->questions_count, count($pool)) : count($pool);

        return array_values(array_slice($pool, 0, $count));
    }

    public function questionsForAttempt(CbtExamAttempt $attempt, CbtExam $exam): Collection
    {
        $questions = Question::whereIn('id', $attempt->question_ids)->get()->keyBy('id');

        return collect($attempt->question_ids)
            ->map(fn ($id) => $questions->get($id))
            ->filter()
            ->values()
            ->map(function (Question $q) use ($exam) {
                if ($exam->randomize_options && $q->type === QuestionType::Mcq && is_array($q->options)) {
                    $opts = $q->options;
                    shuffle($opts);
                    $q->setAttribute('display_options', $opts);
                } else {
                    $q->setAttribute('display_options', $q->options);
                }

                return $q;
            });
    }

    public function saveAnswer(CbtExamAttempt $attempt, int $questionId, mixed $answer): void
    {
        abort_unless($attempt->status === ExamAttemptStatus::InProgress, 422);

        if ($attempt->isExpired()) {
            $this->submitAttempt($attempt, auto: true);

            return;
        }

        CbtExamAttemptAnswer::updateOrCreate(
            ['cbt_exam_attempt_id' => $attempt->id, 'question_id' => $questionId],
            ['answer' => ['value' => $answer]]
        );
    }

    public function recordViolation(CbtExamAttempt $attempt, string $type): void
    {
        if ($attempt->status !== ExamAttemptStatus::InProgress) {
            return;
        }

        $violations = $attempt->violations ?? [];
        $violations[] = ['type' => $type, 'at' => now()->toIso8601String()];

        if ($type === 'tab_switch') {
            $attempt->increment('tab_switch_count');
        }

        if ($type === 'fullscreen_exit') {
            $attempt->increment('fullscreen_exit_count');
        }

        $attempt->update(['violations' => $violations]);

        $exam = CbtExam::withoutGlobalScopes()->find($attempt->cbt_exam_id);
        if ($exam && $exam->anti_cheat_enabled && $attempt->tab_switch_count > $exam->max_tab_switches) {
            $attempt->update(['status' => ExamAttemptStatus::Flagged]);
            $this->submitAttempt($attempt->fresh(), auto: true);
        }
    }

    public function submitAttempt(CbtExamAttempt $attempt, bool $auto = false): CbtExamAttempt
    {
        return DB::transaction(function () use ($attempt, $auto) {
            if ($attempt->status !== ExamAttemptStatus::InProgress && $attempt->status !== ExamAttemptStatus::Flagged) {
                return $attempt;
            }

            $exam = $attempt->exam()->with('questionBank')->first();
            $questions = Question::whereIn('id', $attempt->question_ids)->get()->keyBy('id');
            $maxScore = 0;
            $score = 0;

            foreach ($attempt->question_ids as $qid) {
                $question = $questions->get($qid);
                if (! $question) {
                    continue;
                }

                $maxScore += (float) $question->marks;
                $answerRow = CbtExamAttemptAnswer::where('cbt_exam_attempt_id', $attempt->id)
                    ->where('question_id', $qid)
                    ->first();

                $value = $answerRow?->answer['value'] ?? null;
                [$isCorrect, $marks] = $this->gradeAnswer($question, $value);

                CbtExamAttemptAnswer::updateOrCreate(
                    ['cbt_exam_attempt_id' => $attempt->id, 'question_id' => $qid],
                    [
                        'answer' => ['value' => $value],
                        'is_correct' => $isCorrect,
                        'marks_awarded' => $marks,
                    ]
                );

                $score += $marks;
            }

            $percentage = $maxScore > 0 ? round(($score / $maxScore) * 100, 2) : 0;
            $status = $attempt->status === ExamAttemptStatus::Flagged
                ? ExamAttemptStatus::Flagged
                : ExamAttemptStatus::Submitted;

            $attempt->update([
                'submitted_at' => now(),
                'score' => $score,
                'max_score' => $maxScore,
                'percentage' => $percentage,
                'status' => $status,
            ]);

            return $attempt->fresh(['answers', 'exam']);
        });
    }

    public function gradeAnswer(Question $question, mixed $studentAnswer): array
    {
        $marks = 0.0;
        $correct = $question->correct_answer['value'] ?? $question->correct_answer;
        $value = is_string($studentAnswer) ? trim($studentAnswer) : $studentAnswer;

        $isCorrect = match ($question->type) {
            QuestionType::Mcq, QuestionType::TrueFalse => (string) $value === (string) $correct,
            QuestionType::ShortAnswer => strcasecmp(trim((string) $value), trim((string) $correct)) === 0,
        };

        if ($isCorrect) {
            $marks = (float) $question->marks;
        }

        return [$isCorrect, $marks];
    }

    public function availableExamsForStudent(Student $student): Collection
    {
        return $this->publishedExamsQueryForStudent($student)
            ->get()
            ->filter(fn (CbtExam $e) => $e->isScheduledOpen())
            ->filter(function (CbtExam $exam) use ($student) {
                $access = $this->examAccessForStudent($student, $exam);

                return $access['can_start'] || $access['can_resume'];
            })
            ->values();
    }

    /**
     * Published exams still open on schedule but the student has used all allowed attempts.
     *
     * @return Collection<int, CbtExam>
     */
    public function completedExamsForStudent(Student $student): Collection
    {
        return $this->publishedExamsQueryForStudent($student)
            ->get()
            ->filter(fn (CbtExam $e) => $e->isScheduledOpen())
            ->filter(function (CbtExam $exam) use ($student) {
                $access = $this->examAccessForStudent($student, $exam);

                return ! $access['can_start'] && ! $access['can_resume'] && $access['attempts_used'] > 0;
            })
            ->values();
    }

    /**
     * @return array{
     *     can_start: bool,
     *     can_resume: bool,
     *     attempts_used: int,
     *     max_attempts: int,
     *     in_progress_uuid: ?string,
     *     latest_percentage: float|null,
     *     message: ?string
     * }
     */
    public function examAccessForStudent(Student $student, CbtExam $exam): array
    {
        $attempts = CbtExamAttempt::query()
            ->where('cbt_exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->orderByDesc('started_at')
            ->get();

        $inProgress = $attempts->first(
            fn (CbtExamAttempt $a) => $a->status === ExamAttemptStatus::InProgress
        );

        $attemptsUsed = $attempts->filter(
            fn (CbtExamAttempt $a) => in_array($a->status, [
                ExamAttemptStatus::Submitted,
                ExamAttemptStatus::Flagged,
                ExamAttemptStatus::Expired,
            ], true)
        )->count();

        $maxAttempts = max(1, (int) $exam->max_attempts);
        $canResume = $inProgress !== null;
        $canStart = ! $canResume && $attemptsUsed < $maxAttempts;

        $latestPercentage = $attempts
            ->first(fn (CbtExamAttempt $a) => $a->percentage !== null)
            ?->percentage;

        $message = null;
        if (! $canStart && ! $canResume && $attemptsUsed >= $maxAttempts) {
            $message = "You have used all {$maxAttempts} attempt(s) for this exam.";
        }

        return [
            'can_start' => $canStart,
            'can_resume' => $canResume,
            'attempts_used' => $attemptsUsed,
            'max_attempts' => $maxAttempts,
            'in_progress_uuid' => $inProgress?->uuid,
            'latest_percentage' => $latestPercentage !== null ? (float) $latestPercentage : null,
            'message' => $message,
        ];
    }

    public function upcomingExamsForStudent(Student $student): Collection
    {
        return $this->publishedExamsQueryForStudent($student)
            ->where('starts_at', '>', now())
            ->orderBy('starts_at')
            ->get();
    }

    /**
     * @return array{open:int,upcoming:int,draft:int,wrong_section:int,reasons:array<int,string>}
     */
    public function examVisibilitySummary(Student $student): array
    {
        $reasons = [];

        if (! $student->section_id) {
            $reasons[] = 'Your student profile has no class arm assigned. Ask the school admin to place you in a section.';
        }

        $schoolExams = CbtExam::withoutGlobalScopes()
            ->where('school_id', $student->school_id)
            ->count();

        if ($schoolExams === 0) {
            $reasons[] = 'No exams have been created for your school yet.';
        }

        $draft = CbtExam::withoutGlobalScopes()
            ->where('school_id', $student->school_id)
            ->when($student->section_id, fn ($q) => $q->where('section_id', $student->section_id))
            ->where('is_published', false)
            ->count();

        if ($draft > 0) {
            $reasons[] = "{$draft} exam(s) exist for your class but are still in draft (not published).";
        }

        $wrongSection = 0;
        if ($student->section_id) {
            $wrongSection = CbtExam::withoutGlobalScopes()
                ->where('school_id', $student->school_id)
                ->where('is_published', true)
                ->where('section_id', '!=', $student->section_id)
                ->count();
        }

        if ($wrongSection > 0) {
            $reasons[] = "{$wrongSection} published exam(s) belong to other class arms, not yours.";
        }

        $open = $this->availableExamsForStudent($student);
        $upcoming = $this->upcomingExamsForStudent($student);

        if ($open->isEmpty() && $upcoming->isEmpty() && $reasons === []) {
            $reasons[] = 'Published exams may be outside the current schedule (not started yet or already ended).';
        }

        return [
            'open' => $open->count(),
            'upcoming' => $upcoming->count(),
            'draft' => $draft,
            'wrong_section' => $wrongSection,
            'reasons' => $reasons,
        ];
    }

    protected function publishedExamsQueryForStudent(Student $student)
    {
        return CbtExam::withoutGlobalScopes()
            ->where('school_id', $student->school_id)
            ->where('section_id', $student->section_id)
            ->where('is_published', true)
            ->with(['subject', 'questionBank']);
    }

    public function paginateMaterials(int $schoolId, int $perPage = 12): LengthAwarePaginator
    {
        return StudyMaterial::withoutGlobalScopes()
            ->withTrashed()
            ->where('school_id', $schoolId)
            ->with(['section.schoolClass', 'subject'])
            ->latest()
            ->paginate($perPage);
    }

    public function saveMaterial(School $school, array $data, ?StudyMaterial $material = null): StudyMaterial
    {
        $payload = [
            'school_id' => $school->id,
            'section_id' => $data['section_id'],
            'subject_id' => $data['subject_id'] ?: null,
            'teacher_id' => $data['teacher_id'] ?? null,
            'title' => $data['title'],
            'type' => $data['type'] ?? StudyMaterialType::Document->value,
            'description' => $data['description'] ?? null,
            'url' => $data['url'] ?? null,
            'file_path' => $data['file_path'] ?? null,
            'duration_seconds' => $data['duration_seconds'] ?? null,
            'is_published' => $data['is_published'] ?? true,
        ];

        if ($material) {
            $material->update($payload);

            return $material->fresh();
        }

        return StudyMaterial::withoutGlobalScopes()->create($payload);
    }

    public function materialsForStudent(Student $student): Collection
    {
        return StudyMaterial::withoutGlobalScopes()
            ->where('school_id', $student->school_id)
            ->where('section_id', $student->section_id)
            ->where('is_published', true)
            ->with('subject')
            ->latest()
            ->get();
    }

    public function paginateAssignments(int $schoolId, int $perPage = 10): LengthAwarePaginator
    {
        return LearningAssignment::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->with(['section.schoolClass', 'subject'])
            ->withCount('submissions')
            ->latest()
            ->paginate($perPage);
    }

    public function saveAssignment(School $school, array $data, ?LearningAssignment $assignment = null): LearningAssignment
    {
        $payload = [
            'school_id' => $school->id,
            'section_id' => $data['section_id'],
            'subject_id' => $data['subject_id'] ?: null,
            'teacher_id' => $data['teacher_id'] ?? null,
            'study_material_id' => $data['study_material_id'] ?? null,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'due_date' => $data['due_date'],
            'max_score' => $data['max_score'] ?? 100,
            'is_published' => $data['is_published'] ?? true,
        ];

        if ($assignment) {
            $assignment->update($payload);

            return $assignment->fresh();
        }

        return LearningAssignment::withoutGlobalScopes()->create($payload);
    }

    public function submitAssignment(LearningAssignment $assignment, Student $student, array $data): LearningSubmission
    {
        return LearningSubmission::updateOrCreate(
            [
                'learning_assignment_id' => $assignment->id,
                'student_id' => $student->id,
            ],
            [
                'content' => $data['content'] ?? null,
                'file_path' => $data['file_path'] ?? null,
                'status' => 'submitted',
                'submitted_at' => now(),
            ]
        );
    }

    /** @return Collection<int, LearningSubmission> */
    public function submissionsForAssignment(LearningAssignment $assignment): Collection
    {
        return LearningSubmission::query()
            ->where('learning_assignment_id', $assignment->id)
            ->with(['student.section.schoolClass'])
            ->orderByDesc('submitted_at')
            ->get();
    }

    /**
     * @param  array{score?: string|null, feedback?: string|null}  $data
     */
    public function updateAssignmentSubmissionScore(
        LearningAssignment $assignment,
        LearningSubmission $submission,
        array $data,
    ): LearningSubmission {
        abort_unless($submission->learning_assignment_id === $assignment->id, 404);

        $score = $data['score'] ?? null;
        $feedback = array_key_exists('feedback', $data)
            ? ($data['feedback'] ?? null)
            : $submission->feedback;

        if ($score === '' || $score === null) {
            $submission->update(['feedback' => $feedback]);

            return $submission->fresh();
        }

        $scoreValue = (float) $score;
        $maxScore = (float) $assignment->max_score;
        if ($scoreValue < 0 || $scoreValue > $maxScore) {
            throw ValidationException::withMessages([
                'score' => ["Score must be between 0 and {$maxScore}."],
            ]);
        }

        $submission->update([
            'score' => $scoreValue,
            'feedback' => $feedback,
            'status' => 'graded',
        ]);

        return $submission->fresh();
    }

    /** @return Collection<int, array<string, mixed>> */
    public function exportAssignmentRows(LearningAssignment $assignment): Collection
    {
        return $this->submissionsForAssignment($assignment)->map(function (LearningSubmission $submission) use ($assignment) {
            $student = $submission->student;
            $section = $student?->section;

            return [
                'student_name' => $student?->fullName() ?? '',
                'admission_number' => $student?->admission_number ?? '',
                'class_arm' => $section
                    ? trim(($section->schoolClass?->name ?? '').' — '.($section->name ?? ''))
                    : '',
                'answer' => $submission->content ?? '',
                'submitted_at' => $submission->submitted_at?->format('Y-m-d H:i:s') ?? '',
                'score' => $submission->score !== null ? (string) $submission->score : '',
                'max_score' => (string) $assignment->max_score,
                'feedback' => $submission->feedback ?? '',
                'status' => $submission->status,
            ];
        });
    }

    public function assignmentsForStudent(Student $student): Collection
    {
        return LearningAssignment::withoutGlobalScopes()
            ->where('school_id', $student->school_id)
            ->where('section_id', $student->section_id)
            ->where('is_published', true)
            ->with(['subject', 'submissions' => fn ($q) => $q->where('student_id', $student->id)])
            ->orderBy('due_date')
            ->get();
    }

    public function deleteBank(QuestionBank $bank): void
    {
        $bank->delete();
    }

    public function deleteQuestion(Question $question): void
    {
        $question->delete();
    }

    public function deleteExam(CbtExam $exam): void
    {
        $exam->delete();
    }

    public function deleteMaterial(StudyMaterial $material): void
    {
        $material->delete();
    }

    public function deleteAssignment(LearningAssignment $assignment): void
    {
        $assignment->delete();
    }

    public function findByUuid(string $modelClass, string $uuid, int $schoolId): ?Model
    {
        return $modelClass::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('uuid', $uuid)
            ->first();
    }

    protected function normalizeOptions(array|string $options, string $type): ?array
    {
        if ($type === QuestionType::TrueFalse->value) {
            return ['True', 'False'];
        }

        if (is_string($options)) {
            $options = array_filter(array_map('trim', explode("\n", $options)));
        }

        return $options ?: null;
    }

    protected function normalizeCorrect(string $correct, string $type, ?array $options): array
    {
        return ['value' => $type === QuestionType::TrueFalse->value ? $correct : trim($correct)];
    }
}
