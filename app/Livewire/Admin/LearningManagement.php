<?php

namespace App\Livewire\Admin;

use App\Enums\QuestionType;
use App\Enums\StudyMaterialType;
use App\Models\CbtExam;
use App\Models\LearningAssignment;
use App\Models\LearningSubmission;
use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\School;
use App\Models\StudyMaterial;
use App\Models\Teacher;
use App\Services\CbtService;
use App\Services\SchoolSettingsService;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('CBT & E-Learning')]
class LearningManagement extends Component
{
    use WithFileUploads, WithPagination;

    #[Url]
    public string $tab = 'overview';

    #[Url]
    public ?string $bankUuid = null;

    public string $search = '';

    public bool $showForm = false;

    public ?string $editingUuid = null;

    public ?string $editingQuestionUuid = null;

    public string $form_name = '';

    public string $form_description = '';

    public bool $form_active = true;

    public ?int $form_subject_id = null;

    public string $q_stem = '';

    public string $q_type = 'mcq';

    public string $q_options = '';

    public string $q_correct = '';

    public string $q_marks = '1';

    public $q_import_file;

    public string $q_import_text = '';

    public string $exam_title = '';

    public string $exam_instructions = '';

    public ?int $exam_bank_id = null;

    public ?int $exam_section_id = null;

    public ?int $exam_subject_id = null;

    public string $exam_duration = '60';

    public string $exam_starts = '';

    public string $exam_ends = '';

    public string $exam_questions_count = '';

    public bool $exam_randomize = true;

    public bool $exam_anti_cheat = true;

    public string $exam_max_tabs = '3';

    public bool $exam_published = false;

    public string $mat_title = '';

    public string $mat_type = 'document';

    public string $mat_url = '';

    public string $mat_description = '';

    public bool $mat_published = true;

    public ?int $mat_section_id = null;

    public ?int $mat_subject_id = null;

    public string $asg_title = '';

    public string $asg_description = '';

    public ?int $asg_section_id = null;

    public ?int $asg_subject_id = null;

    public string $asg_due = '';

    public bool $asg_published = true;

    public ?string $analyticsExamUuid = null;

    #[Url]
    public ?string $viewExamUuid = null;

    #[Url]
    public ?string $viewAssignmentUuid = null;

    /** @var array<string, array{score: string, feedback: string}> */
    public array $assignmentScores = [];

    public function mount(CbtService $service, SchoolSettingsService $settings): void
    {
        abort_unless(auth()->user()?->can('cbt.view'), 403);
        $this->asg_due = now()->addWeek()->format('Y-m-d');
        $this->ensureDefaultBankSelected();

        if ($this->viewAssignmentUuid) {
            $this->refreshAssignmentScores($service, $settings);
        }
    }

    public function updatedTab(): void
    {
        $this->resetPage();
        $this->showForm = false;
        $this->resetFormState();
        $this->resetQuestionForm();

        if ($this->tab !== 'exams') {
            $this->viewExamUuid = null;
        }

        if ($this->tab !== 'assignments') {
            $this->viewAssignmentUuid = null;
            $this->assignmentScores = [];
        }

        if ($this->tab === 'banks') {
            $this->ensureDefaultBankSelected();
        }
    }

    public function selectBank(string $uuid): void
    {
        $this->bankUuid = $uuid;
        $this->tab = 'banks';
        $this->resetQuestionForm();
    }

    public function viewExam(string $uuid): void
    {
        $this->viewExamUuid = $uuid;
        $this->tab = 'exams';
        $this->showForm = false;
    }

    public function viewExamAnalytics(string $uuid): void
    {
        $this->analyticsExamUuid = $uuid;
        $this->tab = 'analytics';
    }

    public function closeExamView(): void
    {
        $this->viewExamUuid = null;
    }

    public function viewAssignment(string $uuid, CbtService $service, SchoolSettingsService $settings): void
    {
        $this->viewAssignmentUuid = $uuid;
        $this->tab = 'assignments';
        $this->showForm = false;
        $this->editingUuid = null;
        $this->refreshAssignmentScores($service, $settings);
    }

    public function closeAssignmentView(): void
    {
        $this->viewAssignmentUuid = null;
        $this->assignmentScores = [];
    }

    public function openCreateForm(): void
    {
        $this->resetFormState();
        $this->showForm = true;
    }

    public function cancelForm(): void
    {
        $this->resetFormState();
        $this->showForm = false;
    }

    public function cancelEditQuestion(): void
    {
        $this->resetQuestionForm();
    }

    public function editBank(string $uuid, CbtService $service, SchoolSettingsService $settings): void
    {
        abort_unless($this->canManageCbt(), 403);
        $school = $settings->currentSchool();
        abort_unless($school, 404);
        $bank = $service->findByUuid(QuestionBank::class, $uuid, $school->id);
        abort_unless($bank, 404);

        $this->populateBankForm($bank);
        $this->tab = 'banks';
        $this->showForm = true;
    }

    public function deleteBank(string $uuid, CbtService $service, SchoolSettingsService $settings): void
    {
        abort_unless($this->canManageCbt(), 403);
        $school = $settings->currentSchool();
        abort_unless($school, 404);
        $bank = $service->findByUuid(QuestionBank::class, $uuid, $school->id);
        abort_unless($bank, 404);

        if ($this->bankUuid === $uuid) {
            $this->bankUuid = null;
        }
        if ($this->editingUuid === $uuid) {
            $this->cancelForm();
        }

        $service->deleteBank($bank);
        $this->dispatch('toast', type: 'success', message: 'Question bank deleted.');
    }

    public function editQuestion(string $uuid, SchoolSettingsService $settings): void
    {
        abort_unless($this->canManageCbt(), 403);
        $school = $settings->currentSchool();
        abort_unless($school, 404);
        $bank = $this->resolveQuestionBank($school);
        abort_unless($bank, 404);

        $question = Question::where('uuid', $uuid)->where('question_bank_id', $bank->id)->first();
        abort_unless($question, 404);

        $this->editingQuestionUuid = $question->uuid;
        $this->q_stem = $question->stem;
        $this->q_type = $question->type->value;
        $this->q_options = is_array($question->options) ? implode("\n", $question->options) : '';
        $this->q_correct = (string) ($question->correct_answer['value'] ?? '');
        $this->q_marks = (string) $question->marks;
    }

    public function deleteQuestion(string $uuid, CbtService $service, SchoolSettingsService $settings): void
    {
        abort_unless($this->canManageCbt(), 403);
        $school = $settings->currentSchool();
        abort_unless($school, 404);
        $bank = $this->resolveQuestionBank($school);
        abort_unless($bank, 404);

        $question = Question::where('uuid', $uuid)->where('question_bank_id', $bank->id)->first();
        abort_unless($question, 404);

        if ($this->editingQuestionUuid === $uuid) {
            $this->resetQuestionForm();
        }

        $service->deleteQuestion($question);
        $this->dispatch('toast', type: 'success', message: 'Question deleted.');
    }

    public function editExam(string $uuid, CbtService $service, SchoolSettingsService $settings): void
    {
        abort_unless($this->canManageCbt(), 403);
        $school = $settings->currentSchool();
        abort_unless($school, 404);
        $exam = $service->findByUuid(CbtExam::class, $uuid, $school->id);
        abort_unless($exam, 404);

        $this->populateExamForm($exam);
        $this->tab = 'exams';
        $this->viewExamUuid = null;
        $this->showForm = true;
    }

    public function deleteExam(string $uuid, CbtService $service, SchoolSettingsService $settings): void
    {
        abort_unless($this->canManageCbt(), 403);
        $school = $settings->currentSchool();
        abort_unless($school, 404);
        $exam = $service->findByUuid(CbtExam::class, $uuid, $school->id);
        abort_unless($exam, 404);

        if ($this->viewExamUuid === $uuid) {
            $this->viewExamUuid = null;
        }
        if ($this->analyticsExamUuid === $uuid) {
            $this->analyticsExamUuid = null;
        }
        if ($this->editingUuid === $uuid) {
            $this->cancelForm();
        }

        $service->deleteExam($exam);
        $this->dispatch('toast', type: 'success', message: 'Exam deleted.');
    }

    public function editMaterial(string $uuid, CbtService $service, SchoolSettingsService $settings): void
    {
        abort_unless($this->canManageCbt(), 403);
        $school = $settings->currentSchool();
        abort_unless($school, 404);
        $material = $service->findByUuid(StudyMaterial::class, $uuid, $school->id);
        abort_unless($material, 404);

        $this->populateMaterialForm($material);
        $this->tab = 'materials';
        $this->showForm = true;
    }

    public function deleteMaterial(string $uuid, CbtService $service, SchoolSettingsService $settings): void
    {
        abort_unless($this->canManageCbt(), 403);
        $school = $settings->currentSchool();
        abort_unless($school, 404);
        $material = $service->findByUuid(StudyMaterial::class, $uuid, $school->id);
        abort_unless($material, 404);

        if ($this->editingUuid === $uuid) {
            $this->cancelForm();
        }

        $service->deleteMaterial($material);
        $this->dispatch('toast', type: 'success', message: 'Study material deleted.');
    }

    public function editAssignment(string $uuid, CbtService $service, SchoolSettingsService $settings): void
    {
        abort_unless($this->canManageCbt(), 403);
        $school = $settings->currentSchool();
        abort_unless($school, 404);
        $assignment = $service->findByUuid(LearningAssignment::class, $uuid, $school->id);
        abort_unless($assignment, 404);

        $this->closeAssignmentView();
        $this->populateAssignmentForm($assignment);
        $this->tab = 'assignments';
        $this->showForm = true;
    }

    public function deleteAssignment(string $uuid, CbtService $service, SchoolSettingsService $settings): void
    {
        abort_unless($this->canManageCbt(), 403);
        $school = $settings->currentSchool();
        abort_unless($school, 404);
        $assignment = $service->findByUuid(LearningAssignment::class, $uuid, $school->id);
        abort_unless($assignment, 404);

        if ($this->editingUuid === $uuid) {
            $this->cancelForm();
        }

        if ($this->viewAssignmentUuid === $uuid) {
            $this->closeAssignmentView();
        }

        $service->deleteAssignment($assignment);
        $this->dispatch('toast', type: 'success', message: 'Assignment deleted.');
    }

    public function autoSaveAssignmentScore(
        string $submissionUuid,
        CbtService $service,
        SchoolSettingsService $settings,
    ): void {
        abort_unless($this->canManageCbt() && $this->viewAssignmentUuid, 403);

        $school = $settings->currentSchool();
        abort_unless($school, 404);

        $assignment = $service->findByUuid(LearningAssignment::class, $this->viewAssignmentUuid, $school->id);
        abort_unless($assignment, 404);

        $submission = LearningSubmission::where('uuid', $submissionUuid)
            ->where('learning_assignment_id', $assignment->id)
            ->firstOrFail();

        try {
            $service->updateAssignmentSubmissionScore(
                $assignment,
                $submission,
                $this->assignmentScores[$submissionUuid] ?? [],
            );
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first() ?? 'Invalid score.';
            $this->dispatch('toast', type: 'error', message: $message);

            throw $e;
        }
    }

    public function exportAssignmentSubmissions(
        string $uuid,
        CbtService $service,
        SchoolSettingsService $settings,
    ) {
        abort_unless($this->canManageCbt(), 403);

        $school = $settings->currentSchool();
        abort_unless($school, 404);

        $assignment = $service->findByUuid(LearningAssignment::class, $uuid, $school->id);
        abort_unless($assignment, 404);

        $rows = $service->exportAssignmentRows($assignment);

        if ($rows->isEmpty()) {
            $this->dispatch('toast', type: 'error', message: 'No student submissions to export.');

            return null;
        }

        $slug = Str::slug($assignment->title);
        $filename = "assignment-submissions-{$slug}-".now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['student_name', 'admission_number', 'class_arm', 'answer', 'submitted_at', 'score', 'max_score', 'feedback', 'status']);

            foreach ($rows as $row) {
                fputcsv($out, [
                    $row['student_name'],
                    $row['admission_number'],
                    $row['class_arm'],
                    $row['answer'],
                    $row['submitted_at'],
                    $row['score'],
                    $row['max_score'],
                    $row['feedback'],
                    $row['status'],
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function save(CbtService $service, SchoolSettingsService $settings): void
    {
        abort_unless($this->canManageCbt(), 403);
        $school = $settings->currentSchool();
        if (! $school) {
            $this->dispatch('toast', type: 'error', message: 'No active school context.');

            return;
        }

        match ($this->tab) {
            'banks' => $this->saveBank($service, $school),
            'exams' => $this->saveExam($service, $school),
            'materials' => $this->saveMaterial($service, $school),
            'assignments' => $this->saveAssignment($service, $school),
            default => null,
        };
    }

    protected function saveBank(CbtService $service, $school): void
    {
        $this->validate(['form_name' => 'required|string|max:150']);
        $bank = $this->editingUuid ? $service->findByUuid(QuestionBank::class, $this->editingUuid, $school->id) : null;
        $record = $service->saveBank($school, [
            'name' => $this->form_name,
            'description' => $this->form_description,
            'subject_id' => $this->form_subject_id,
            'is_active' => $this->form_active,
        ], $bank, auth()->user());
        $this->bankUuid = $record->uuid;
        $this->resetFormState();
        $this->showForm = false;
        $this->dispatch('toast', type: 'success', message: $bank ? 'Question bank updated.' : 'Question bank created.');
    }

    public function addQuestion(): void
    {
        abort_unless($this->canManageCbt(), 403);

        $settings = app(SchoolSettingsService::class);
        $service = app(CbtService::class);
        $school = $settings->currentSchool();

        if (! $school) {
            $this->dispatch('toast', type: 'error', message: 'No active school context.');

            return;
        }

        $this->ensureDefaultBankSelected();
        $bank = $this->resolveQuestionBank($school);

        if (! $bank) {
            $this->dispatch('toast', type: 'error', message: 'Select or create a question bank first.');

            return;
        }

        try {
            $this->validate([
                'q_stem' => 'required|string',
                'q_correct' => 'required|string',
                'q_marks' => 'required|numeric|min:0.5',
            ]);
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first()
                ?? 'Enter the question text, correct answer, and marks.';
            $this->dispatch('toast', type: 'error', message: $message);

            throw $e;
        }

        $question = null;
        if ($this->editingQuestionUuid) {
            $question = Question::where('uuid', $this->editingQuestionUuid)
                ->where('question_bank_id', $bank->id)
                ->first();
            if (! $question) {
                $this->dispatch('toast', type: 'error', message: 'Question not found.');

                return;
            }
        }

        $service->saveQuestion($bank, [
            'stem' => trim($this->q_stem),
            'type' => $this->q_type,
            'options' => $this->q_options,
            'correct_answer' => trim($this->q_correct),
            'marks' => $this->q_marks,
        ], $question);

        $this->bankUuid = $bank->uuid;
        $this->resetQuestionForm();
        $this->dispatch('toast', type: 'success', message: $question ? 'Question updated.' : 'Question added.');
    }

    public function importQuestions(CbtService $service, SchoolSettingsService $settings): void
    {
        abort_unless($this->canManageCbt(), 403);
        $school = $settings->currentSchool();
        if (! $school) {
            $this->dispatch('toast', type: 'error', message: 'No active school context.');

            return;
        }

        $bank = $this->resolveQuestionBank($school);
        if (! $bank) {
            $this->dispatch('toast', type: 'error', message: 'Select or create a question bank first.');

            return;
        }

        $this->validate([
            'q_import_file' => 'nullable|file|mimes:csv,txt|max:5120',
            'q_import_text' => 'nullable|string',
        ]);

        $rows = [];

        if ($this->q_import_file) {
            $rows = array_merge($rows, $this->parseCsvText((string) file_get_contents($this->q_import_file->getRealPath())));
        }

        if (trim($this->q_import_text) !== '') {
            $rows = array_merge($rows, $this->parseCsvText($this->q_import_text));
        }

        if ($rows === []) {
            $this->dispatch('toast', type: 'error', message: 'Provide CSV content or upload a CSV file.');
            return;
        }

        $result = $service->importQuestions($bank, $rows);
        $this->q_import_file = null;
        $this->q_import_text = '';
        $this->dispatch(
            'toast',
            type: $result['imported'] > 0 ? 'success' : 'error',
            message: "Imported {$result['imported']} question(s), skipped {$result['skipped']}.",
        );
    }

    public function exportQuestions(CbtService $service, SchoolSettingsService $settings)
    {
        $school = $settings->currentSchool();
        if (! $school) {
            $this->dispatch('toast', type: 'error', message: 'No active school context for export.');

            return null;
        }

        $bank = $this->resolveQuestionBank($school)?->load('questions');
        if (! $bank) {
            $this->dispatch('toast', type: 'error', message: 'No question bank found to export.');

            return null;
        }

        $filename = 'question-bank-'.Str::slug($bank->name).'.csv';

        return response()->streamDownload(function () use ($bank): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['stem', 'type', 'options', 'correct_answer', 'marks', 'explanation']);

            foreach ($bank->questions as $q) {
                fputcsv($out, [
                    $q->stem,
                    $q->type->value,
                    is_array($q->options) ? implode('|', $q->options) : '',
                    $q->correct_answer['value'] ?? '',
                    (string) $q->marks,
                    $q->explanation ?? '',
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function exportExamAttempts(CbtService $service, SchoolSettingsService $settings)
    {
        $school = $settings->currentSchool();
        if (! $school) {
            $this->dispatch('toast', type: 'error', message: 'No active school context for export.');

            return null;
        }

        if (! $this->analyticsExamUuid) {
            $this->dispatch('toast', type: 'error', message: 'Select an exam to export attempts.');

            return null;
        }

        $exam = $service->findByUuid(CbtExam::class, $this->analyticsExamUuid, $school->id);
        if (! $exam) {
            $this->dispatch('toast', type: 'error', message: 'Exam not found for export.');

            return null;
        }

        $rows = $service->attemptedStudentsForExam($exam);
        if ($rows->isEmpty()) {
            $this->dispatch('toast', type: 'error', message: 'No attempted students to export.');

            return null;
        }

        $filename = $service->attemptedStudentsExportFilename($exam);

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['student_name', 'admission_number', 'section', 'score', 'max_score', 'percentage', 'status', 'submitted_at']);

            foreach ($rows as $row) {
                fputcsv($out, [
                    $row['student_name'],
                    $row['admission_number'],
                    $row['section'],
                    $row['score'],
                    $row['max_score'],
                    $row['percentage'],
                    $row['status'],
                    $row['submitted_at'],
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function seedDefaultQuestions(CbtService $service, SchoolSettingsService $settings): void
    {
        abort_unless($this->canManageCbt(), 403);
        $school = $settings->currentSchool();
        if (! $school) {
            $this->dispatch('toast', type: 'error', message: 'No active school context.');

            return;
        }

        $bank = QuestionBank::withoutGlobalScopes()->firstOrCreate(
            ['school_id' => $school->id, 'name' => 'General Science Quiz Bank'],
            ['description' => 'Starter question bank', 'is_active' => true]
        );

        $rows = [
            ['stem' => 'What is H2O commonly known as?', 'type' => 'mcq', 'options' => 'Water|Oxygen|Hydrogen|Salt', 'correct_answer' => 'Water', 'marks' => 2],
            ['stem' => 'The earth revolves around the sun.', 'type' => 'true_false', 'options' => 'True|False', 'correct_answer' => 'True', 'marks' => 1],
            ['stem' => 'What is the chemical symbol for gold?', 'type' => 'short_answer', 'options' => '', 'correct_answer' => 'Au', 'marks' => 2],
        ];

        $result = $service->importQuestions($bank, $rows);
        $this->bankUuid = $bank->uuid;
        $this->dispatch('toast', type: 'success', message: "Default questions ready: {$result['imported']} imported.");
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function parseCsvText(string $csv): array
    {
        $csv = trim($csv);
        if ($csv === '') {
            return [];
        }

        $lines = preg_split("/\r\n|\n|\r/", $csv) ?: [];
        if ($lines === []) {
            return [];
        }

        $header = str_getcsv(array_shift($lines));
        $header = array_map(
            fn (string $value): string => strtolower(trim($value)),
            $header ?: []
        );

        $hasHeader = array_intersect($header, ['stem', 'type', 'options', 'correct_answer', 'marks']) !== [];
        if (! $hasHeader) {
            array_unshift($lines, implode(',', $header));
            $header = ['stem', 'type', 'options', 'correct_answer', 'marks', 'explanation'];
        }

        $rows = [];
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }

            $cols = str_getcsv($line);
            if ($cols === []) {
                continue;
            }

            $row = [];
            foreach ($header as $idx => $key) {
                if ($key === '') {
                    continue;
                }
                $row[$key] = $cols[$idx] ?? null;
            }

            if (! empty($row)) {
                $rows[] = $row;
            }
        }

        return $rows;
    }

    protected function saveExam(CbtService $service, $school): void
    {
        try {
            $this->validate([
                'exam_title' => 'required|string|max:200',
                'exam_bank_id' => [
                    'required',
                    'integer',
                    Rule::exists('question_banks', 'id')->where(fn ($q) => $q->where('school_id', $school->id)),
                ],
                'exam_section_id' => [
                    'required',
                    'integer',
                    Rule::exists('sections', 'id')->where(fn ($q) => $q->where('school_id', $school->id)),
                ],
                'exam_duration' => 'required|integer|min:5|max:600',
                'exam_subject_id' => ['nullable', 'integer', Rule::exists('subjects', 'id')->where(fn ($q) => $q->where('school_id', $school->id))],
                'exam_starts' => 'nullable|date',
                'exam_ends' => 'nullable|date',
                'exam_questions_count' => 'nullable|integer|min:1',
                'exam_max_tabs' => 'nullable|integer|min:0|max:50',
            ], [
                'exam_bank_id.required' => 'Select a question bank.',
                'exam_section_id.required' => 'Select a class arm.',
                'exam_title.required' => 'Enter an exam title.',
            ]);
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first()
                ?? 'Please complete all required exam fields.';
            $this->dispatch('toast', type: 'error', message: $message);

            throw $e;
        }

        $teacher = Teacher::withoutGlobalScopes()->where('user_id', auth()->id())->first();
        $exam = $this->editingUuid ? $service->findByUuid(CbtExam::class, $this->editingUuid, $school->id) : null;

        $service->saveExam($school, [
            'title' => $this->exam_title,
            'instructions' => $this->exam_instructions,
            'question_bank_id' => (int) $this->exam_bank_id,
            'section_id' => (int) $this->exam_section_id,
            'subject_id' => $this->exam_subject_id ? (int) $this->exam_subject_id : null,
            'teacher_id' => $teacher?->id,
            'duration_minutes' => (int) $this->exam_duration,
            'starts_at' => $this->exam_starts !== '' ? $this->exam_starts : null,
            'ends_at' => $this->exam_ends !== '' ? $this->exam_ends : null,
            'questions_count' => $this->exam_questions_count !== '' ? $this->exam_questions_count : null,
            'randomize_questions' => $this->exam_randomize,
            'anti_cheat_enabled' => $this->exam_anti_cheat,
            'max_tab_switches' => (int) $this->exam_max_tabs,
            'is_published' => $this->exam_published,
        ], $exam);

        $this->resetFormState();
        $this->showForm = false;
        $this->dispatch('toast', type: 'success', message: $exam ? 'Exam updated.' : 'Exam scheduled.');
    }

    protected function saveMaterial(CbtService $service, $school): void
    {
        try {
            $this->validate([
                'mat_title' => 'required|string|max:200',
                'mat_section_id' => [
                    'required',
                    'integer',
                    Rule::exists('sections', 'id')->where(fn ($q) => $q->where('school_id', $school->id)),
                ],
                'mat_subject_id' => ['nullable', 'integer', Rule::exists('subjects', 'id')->where(fn ($q) => $q->where('school_id', $school->id))],
                'mat_type' => 'required|string',
                'mat_url' => 'nullable|url|max:500',
                'mat_description' => 'nullable|string|max:5000',
            ], [
                'mat_title.required' => 'Enter a title.',
                'mat_section_id.required' => 'Select a class arm.',
                'mat_url.url' => 'Enter a valid URL (https://…).',
            ]);
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first()
                ?? 'Please complete all required study material fields.';
            $this->dispatch('toast', type: 'error', message: $message);

            throw $e;
        }

        $teacher = Teacher::withoutGlobalScopes()->where('user_id', auth()->id())->first();
        $material = $this->editingUuid ? $service->findByUuid(StudyMaterial::class, $this->editingUuid, $school->id) : null;

        $service->saveMaterial($school, [
            'title' => $this->mat_title,
            'type' => $this->mat_type,
            'description' => $this->mat_description,
            'url' => $this->mat_url !== '' ? $this->mat_url : null,
            'section_id' => (int) $this->mat_section_id,
            'subject_id' => $this->mat_subject_id ? (int) $this->mat_subject_id : null,
            'teacher_id' => $teacher?->id,
            'is_published' => $this->mat_published,
        ], $material);

        $this->resetFormState();
        $this->showForm = false;
        $this->dispatch('toast', type: 'success', message: $material ? 'Study material updated.' : 'Study material added.');
    }

    protected function saveAssignment(CbtService $service, $school): void
    {
        try {
            $this->validate([
                'asg_title' => 'required|string|max:200',
                'asg_section_id' => [
                    'required',
                    'integer',
                    Rule::exists('sections', 'id')->where(fn ($q) => $q->where('school_id', $school->id)),
                ],
                'asg_subject_id' => ['nullable', 'integer', Rule::exists('subjects', 'id')->where(fn ($q) => $q->where('school_id', $school->id))],
                'asg_due' => 'required|date',
            ], [
                'asg_title.required' => 'Enter an assignment title.',
                'asg_section_id.required' => 'Select a class arm.',
                'asg_due.required' => 'Select a due date.',
            ]);
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first()
                ?? 'Please complete all required assignment fields.';
            $this->dispatch('toast', type: 'error', message: $message);

            throw $e;
        }

        $teacher = Teacher::withoutGlobalScopes()->where('user_id', auth()->id())->first();
        $assignment = $this->editingUuid ? $service->findByUuid(LearningAssignment::class, $this->editingUuid, $school->id) : null;

        $service->saveAssignment($school, [
            'title' => $this->asg_title,
            'description' => $this->asg_description,
            'section_id' => (int) $this->asg_section_id,
            'subject_id' => $this->asg_subject_id ? (int) $this->asg_subject_id : null,
            'teacher_id' => $teacher?->id,
            'due_date' => $this->asg_due,
            'is_published' => $this->asg_published,
        ], $assignment);

        $this->resetFormState();
        $this->showForm = false;
        $this->dispatch('toast', type: 'success', message: $assignment ? 'Assignment updated.' : 'Assignment created.');
    }

    public function render(CbtService $service, SchoolSettingsService $settings): mixed
    {
        $school = $settings->currentSchool();
        $banks = $school && $this->tab === 'banks'
            ? $service->paginateBanks($school->id, ['search' => $this->search])
            : null;

        $bank = ($school && $this->bankUuid)
            ? $service->findByUuid(QuestionBank::class, $this->bankUuid, $school->id)?->load('questions')
            : null;

        $analytics = null;
        if ($school && $this->analyticsExamUuid) {
            $exam = $service->findByUuid(CbtExam::class, $this->analyticsExamUuid, $school->id);
            $analytics = $exam ? $service->examAnalytics($exam) : null;
        }

        $selectedExam = null;
        if ($school && $this->viewExamUuid) {
            $selectedExam = CbtExam::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->where('uuid', $this->viewExamUuid)
                ->with([
                    'section.schoolClass',
                    'subject',
                    'questionBank.questions',
                    'teacher.user',
                ])
                ->first();
        }

        $selectedAssignment = null;
        $assignmentSubmissions = collect();
        if ($school && $this->viewAssignmentUuid) {
            $selectedAssignment = $service->findByUuid(LearningAssignment::class, $this->viewAssignmentUuid, $school->id);
            if ($selectedAssignment) {
                $selectedAssignment->load(['section.schoolClass', 'subject']);
                $assignmentSubmissions = $service->submissionsForAssignment($selectedAssignment);
            }
        }

        return view('livewire.admin.learning-management', [
            'activeSchool' => $school,
            'overview' => $school ? $service->overview($school->id) : [],
            'banks' => $banks,
            'exams' => $school && $this->tab === 'exams' ? $service->paginateExams($school->id) : null,
            'materials' => $school && $this->tab === 'materials' ? $service->paginateMaterials($school->id) : null,
            'assignments' => $school && $this->tab === 'assignments' ? $service->paginateAssignments($school->id) : null,
            'examList' => $school ? CbtExam::withoutGlobalScopes()->where('school_id', $school->id)->orderBy('title')->get() : collect(),
            'selectedBank' => $bank,
            'selectedExam' => $selectedExam,
            'selectedAssignment' => $selectedAssignment,
            'assignmentSubmissions' => $assignmentSubmissions,
            'analytics' => $analytics,
            'subjects' => $school ? \App\Models\Subject::withoutGlobalScopes()->where('school_id', $school->id)->where('is_active', true)->orderBy('name')->get() : collect(),
            'sections' => $school ? \App\Models\Section::withoutGlobalScopes()->where('school_id', $school->id)->with('schoolClass')->orderBy('name')->get() : collect(),
            'banksList' => $school
                ? QuestionBank::withoutGlobalScopes()
                    ->where('school_id', $school->id)
                    ->where('is_active', true)
                    ->withCount('questions')
                    ->orderBy('name')
                    ->get()
                : collect(),
            'questionTypes' => QuestionType::cases(),
            'materialTypes' => StudyMaterialType::cases(),
            'canManage' => $this->canManageCbt(),
        ]);
    }

    protected function canManageCbt(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        if (request()->routeIs('admin.learning', 'teacher.learning')
            && $user->hasRole('school-admin')) {
            return true;
        }

        return $user->can('cbt.manage');
    }

    protected function refreshAssignmentScores(CbtService $service, SchoolSettingsService $settings): void
    {
        if (! $this->viewAssignmentUuid) {
            return;
        }

        $school = $settings->currentSchool();
        if (! $school) {
            return;
        }

        $assignment = $service->findByUuid(LearningAssignment::class, $this->viewAssignmentUuid, $school->id);
        if (! $assignment) {
            return;
        }

        $this->loadAssignmentScores($service->submissionsForAssignment($assignment));
    }

    /** @param  \Illuminate\Support\Collection<int, LearningSubmission>  $submissions */
    protected function loadAssignmentScores($submissions): void
    {
        $this->assignmentScores = [];
        foreach ($submissions as $submission) {
            $this->assignmentScores[$submission->uuid] = [
                'score' => $submission->score !== null ? (string) $submission->score : '',
                'feedback' => $submission->feedback ?? '',
            ];
        }
    }

    protected function populateBankForm(QuestionBank $bank): void
    {
        $this->editingUuid = $bank->uuid;
        $this->form_name = $bank->name;
        $this->form_description = $bank->description ?? '';
        $this->form_active = $bank->is_active;
        $this->form_subject_id = $bank->subject_id;
    }

    protected function populateExamForm(CbtExam $exam): void
    {
        $this->editingUuid = $exam->uuid;
        $this->exam_title = $exam->title;
        $this->exam_instructions = $exam->instructions ?? '';
        $this->exam_bank_id = $exam->question_bank_id;
        $this->exam_section_id = $exam->section_id;
        $this->exam_subject_id = $exam->subject_id;
        $this->exam_duration = (string) $exam->duration_minutes;
        $this->exam_starts = $exam->starts_at?->format('Y-m-d\TH:i') ?? '';
        $this->exam_ends = $exam->ends_at?->format('Y-m-d\TH:i') ?? '';
        $this->exam_questions_count = $exam->questions_count ? (string) $exam->questions_count : '';
        $this->exam_randomize = $exam->randomize_questions;
        $this->exam_anti_cheat = $exam->anti_cheat_enabled;
        $this->exam_max_tabs = (string) $exam->max_tab_switches;
        $this->exam_published = $exam->is_published;
    }

    protected function populateMaterialForm(StudyMaterial $material): void
    {
        $this->editingUuid = $material->uuid;
        $this->mat_title = $material->title;
        $this->mat_type = $material->type->value;
        $this->mat_description = $material->description ?? '';
        $this->mat_url = $material->url ?? '';
        $this->mat_section_id = $material->section_id;
        $this->mat_subject_id = $material->subject_id;
        $this->mat_published = $material->is_published;
    }

    protected function populateAssignmentForm(LearningAssignment $assignment): void
    {
        $this->editingUuid = $assignment->uuid;
        $this->asg_title = $assignment->title;
        $this->asg_description = $assignment->description ?? '';
        $this->asg_section_id = $assignment->section_id;
        $this->asg_subject_id = $assignment->subject_id;
        $this->asg_due = $assignment->due_date->format('Y-m-d');
        $this->asg_published = $assignment->is_published;
    }

    protected function resetFormState(): void
    {
        $this->editingUuid = null;
        $this->form_name = '';
        $this->form_description = '';
        $this->form_active = true;
        $this->form_subject_id = null;
        $this->exam_title = '';
        $this->exam_instructions = '';
        $this->exam_bank_id = null;
        $this->exam_section_id = null;
        $this->exam_subject_id = null;
        $this->exam_duration = '60';
        $this->exam_starts = '';
        $this->exam_ends = '';
        $this->exam_questions_count = '';
        $this->exam_randomize = true;
        $this->exam_anti_cheat = true;
        $this->exam_max_tabs = '3';
        $this->exam_published = false;
        $this->mat_title = '';
        $this->mat_type = 'document';
        $this->mat_description = '';
        $this->mat_url = '';
        $this->mat_section_id = null;
        $this->mat_subject_id = null;
        $this->mat_published = true;
        $this->asg_title = '';
        $this->asg_description = '';
        $this->asg_section_id = null;
        $this->asg_subject_id = null;
        $this->asg_due = now()->addWeek()->format('Y-m-d');
        $this->asg_published = true;
    }

    protected function resetQuestionForm(): void
    {
        $this->editingQuestionUuid = null;
        $this->q_stem = '';
        $this->q_type = 'mcq';
        $this->q_options = '';
        $this->q_correct = '';
        $this->q_marks = '1';
    }

    protected function ensureDefaultBankSelected(): void
    {
        if ($this->tab !== 'banks' || $this->bankUuid) {
            return;
        }

        $school = app(SchoolSettingsService::class)->currentSchool();
        if (! $school) {
            return;
        }

        $this->bankUuid = QuestionBank::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->orderBy('name')
            ->value('uuid');
    }

    protected function resolveQuestionBank(School $school): ?QuestionBank
    {
        if (! $this->bankUuid) {
            $this->bankUuid = QuestionBank::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->orderBy('name')
                ->value('uuid');
        }

        if (! $this->bankUuid) {
            return null;
        }

        return QuestionBank::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('uuid', $this->bankUuid)
            ->first();
    }
}
