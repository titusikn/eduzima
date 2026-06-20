<?php

namespace App\Livewire\Teacher;

use App\Models\HomeworkAssignment;
use App\Models\HomeworkSubmission;
use App\Services\HomeworkService;
use App\Services\SchoolSettingsService;
use App\Services\TeacherAssignmentService;
use App\Services\TeacherPortalService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Assignments')]
class TeacherHomework extends Component
{
    public string $mode = 'list';

    public ?string $editingUuid = null;

    public ?string $viewUuid = null;

    public ?int $section_id = null;

    public ?int $subject_id = null;

    public string $title = '';

    public string $description = '';

    public string $due_date = '';

    public string $max_score = '100';

    public bool $is_published = true;

    /** @var array<string, array{score: string, feedback: string}> */
    public array $scores = [];

    public function mount(): void
    {
        abort_unless(auth()->user()?->hasRole('teacher'), 403);
        $this->due_date = now()->addDays(3)->toDateString();
    }

    public function updatedSectionId(): void
    {
        $this->subject_id = null;
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->mode = 'form';
        $this->editingUuid = null;
        $this->viewUuid = null;
    }

    public function openEdit(string $uuid, HomeworkService $homework, TeacherAssignmentService $assignments): void
    {
        $teacher = $assignments->teacherForUser(auth()->user());
        abort_unless($teacher, 404);

        $hw = $homework->findForTeacher($uuid, $teacher, auth()->user());
        $this->editingUuid = $hw->uuid;
        $this->viewUuid = null;
        $this->section_id = $hw->section_id;
        $this->subject_id = $hw->subject_id;
        $this->title = $hw->title;
        $this->description = $hw->description ?? '';
        $this->due_date = $hw->due_date->toDateString();
        $this->max_score = (string) $hw->max_score;
        $this->is_published = $hw->is_published;
        $this->mode = 'form';
    }

    public function openView(string $uuid, HomeworkService $homework, TeacherAssignmentService $assignments): void
    {
        $teacher = $assignments->teacherForUser(auth()->user());
        abort_unless($teacher, 404);

        $hw = $homework->findForTeacher($uuid, $teacher, auth()->user());
        $this->viewUuid = $hw->uuid;
        $this->editingUuid = null;
        $this->mode = 'view';
        $this->loadScores($homework->submissionsForHomework($hw));
    }

    public function backToList(): void
    {
        $this->mode = 'list';
        $this->editingUuid = null;
        $this->viewUuid = null;
        $this->resetForm();
    }

    public function save(
        TeacherPortalService $portal,
        HomeworkService $homework,
        TeacherAssignmentService $assignments,
    ): void {
        $teacher = $assignments->teacherForUser(auth()->user());
        abort_unless($teacher, 404);

        try {
            $this->validate([
                'section_id' => 'required|exists:sections,id',
                'subject_id' => 'required|exists:subjects,id',
                'title' => 'required|string|max:200',
                'description' => 'nullable|string|max:5000',
                'due_date' => 'required|date',
                'max_score' => 'required|integer|min:1|max:1000',
            ], [
                'section_id.required' => 'Select a class arm.',
                'subject_id.required' => 'Select a subject.',
                'title.required' => 'Enter an assignment title.',
                'due_date.required' => 'Select a due date.',
            ]);
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first()
                ?? 'Please complete all required fields.';
            $this->dispatch('toast', type: 'error', message: $message);

            throw $e;
        }

        $payload = [
            'section_id' => $this->section_id,
            'subject_id' => $this->subject_id,
            'title' => $this->title,
            'description' => $this->description,
            'due_date' => $this->due_date,
            'max_score' => (int) $this->max_score,
            'is_published' => $this->is_published,
        ];

        if ($this->editingUuid) {
            $hw = $homework->findForTeacher($this->editingUuid, $teacher, auth()->user());
            $homework->updateHomework($hw, $teacher, auth()->user(), $payload);
            $message = 'Assignment updated.';
        } else {
            $portal->createHomework($teacher, auth()->user(), $payload);
            $message = 'Assignment created.';
        }

        $this->backToList();
        $this->dispatch('toast', type: 'success', message: $message);
    }

    public function delete(
        string $uuid,
        TeacherPortalService $portal,
        TeacherAssignmentService $assignments,
    ): void {
        $teacher = $assignments->teacherForUser(auth()->user());
        abort_unless($teacher, 404);

        $hw = HomeworkAssignment::withoutGlobalScopes()
            ->where('uuid', $uuid)
            ->where('school_id', $teacher->school_id)
            ->firstOrFail();

        $portal->deleteHomework($hw, $teacher, auth()->user());

        if ($this->viewUuid === $uuid || $this->editingUuid === $uuid) {
            $this->backToList();
        }

        $this->dispatch('toast', type: 'success', message: 'Assignment removed.');
    }

    public function autoSaveScore(
        string $submissionUuid,
        HomeworkService $homework,
        TeacherAssignmentService $assignments,
    ): void {
        $teacher = $assignments->teacherForUser(auth()->user());
        abort_unless($teacher && $this->viewUuid, 404);

        $hw = $homework->findForTeacher($this->viewUuid, $teacher, auth()->user());
        $submission = HomeworkSubmission::where('uuid', $submissionUuid)
            ->where('homework_assignment_id', $hw->id)
            ->firstOrFail();

        try {
            $homework->updateSubmissionScore(
                $hw,
                $submission,
                $teacher,
                auth()->user(),
                $this->scores[$submissionUuid] ?? [],
            );
        } catch (\Illuminate\Validation\ValidationException $e) {
            $message = collect($e->errors())->flatten()->first() ?? 'Invalid score.';
            $this->dispatch('toast', type: 'error', message: $message);

            throw $e;
        }

        $this->dispatch('scores-saved');
    }

    public function exportSubmissions(
        string $uuid,
        HomeworkService $homework,
        TeacherAssignmentService $assignments,
    ) {
        $teacher = $assignments->teacherForUser(auth()->user());
        abort_unless($teacher, 404);

        $hw = $homework->findForTeacher($uuid, $teacher, auth()->user());
        $rows = $homework->exportRows($hw);

        if ($rows->isEmpty()) {
            $this->dispatch('toast', type: 'error', message: 'No student submissions to export.');

            return null;
        }

        $filename = $homework->exportFilename($hw);

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['student_name', 'admission_number', 'class_arm', 'submitted_at', 'score', 'max_score', 'feedback', 'status']);

            foreach ($rows as $row) {
                fputcsv($out, [
                    $row['student_name'],
                    $row['admission_number'],
                    $row['class_arm'],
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

    protected function resetForm(): void
    {
        $this->reset(['title', 'description', 'subject_id', 'section_id']);
        $this->due_date = now()->addDays(3)->toDateString();
        $this->max_score = '100';
        $this->is_published = true;
    }

    /** @param  \Illuminate\Support\Collection<int, HomeworkSubmission>  $submissions */
    protected function loadScores($submissions): void
    {
        $this->scores = [];
        foreach ($submissions as $submission) {
            $this->scores[$submission->uuid] = [
                'score' => $submission->score !== null ? (string) $submission->score : '',
                'feedback' => $submission->feedback ?? '',
            ];
        }
    }

    public function render(
        TeacherPortalService $portal,
        HomeworkService $homework,
        TeacherAssignmentService $assignments,
        SchoolSettingsService $settings,
    ): mixed {
        $teacher = $assignments->teacherForUser(auth()->user());
        $school = $settings->currentSchool();
        $sections = $school ? $assignments->sectionsForUser($school->id, auth()->user()) : collect();
        $subjects = ($teacher && $this->section_id)
            ? $assignments->subjectsForSection($teacher, $this->section_id)
            : collect();

        $assignmentsList = $teacher ? $portal->homeworkForTeacher($teacher, auth()->user()) : collect();

        if ($teacher && $assignmentsList->isNotEmpty()) {
            $counts = \App\Models\HomeworkSubmission::query()
                ->whereIn('homework_assignment_id', $assignmentsList->pluck('id'))
                ->selectRaw('homework_assignment_id, count(*) as total')
                ->groupBy('homework_assignment_id')
                ->pluck('total', 'homework_assignment_id');

            $assignmentsList->each(fn (HomeworkAssignment $hw) => $hw->setAttribute('submission_count', $counts[$hw->id] ?? 0));
        }

        $viewHomework = null;
        $viewSubmissions = collect();

        if ($teacher && $this->mode === 'view' && $this->viewUuid) {
            $viewHomework = $homework->findForTeacher($this->viewUuid, $teacher, auth()->user());
            $viewSubmissions = $homework->submissionsForHomework($viewHomework);
        }

        return view('livewire.teacher.teacher-homework', [
            'assignments' => $assignmentsList,
            'sections' => $sections,
            'subjects' => $subjects,
            'teacher' => $teacher,
            'viewHomework' => $viewHomework,
            'viewSubmissions' => $viewSubmissions,
        ]);
    }
}
