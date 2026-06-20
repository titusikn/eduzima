<?php

namespace App\Livewire\Student;

use App\Services\CbtService;
use App\Support\ResolvesStudent;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('E-Learning')]
class StudentLearning extends Component
{
    use ResolvesStudent;

    /** @var array<string, string> */
    public array $submission = [];

    public function startExam(string $examUuid, CbtService $cbt)
    {
        $student = $this->currentStudent();
        abort_unless($student, 403);

        $exam = \App\Models\CbtExam::withoutGlobalScopes()
            ->where('uuid', $examUuid)
            ->where('school_id', $student->school_id)
            ->firstOrFail();

        $access = $cbt->examAccessForStudent($student, $exam);
        if (! $access['can_start'] && ! $access['can_resume']) {
            $this->dispatch('toast', type: 'error', message: $access['message'] ?? 'You cannot start this exam again.');

            return;
        }

        try {
            $attempt = $cbt->startAttempt($exam, $student);
        } catch (\RuntimeException $e) {
            $this->dispatch('toast', type: 'error', message: $e->getMessage());

            return;
        }

        return $this->redirect(route('student.exams.take', $attempt), navigate: false);
    }

    public function submitAssignment(string $assignmentUuid, CbtService $cbt): void
    {
        $student = $this->currentStudent();
        abort_unless($student, 403);

        $assignment = \App\Models\LearningAssignment::withoutGlobalScopes()
            ->where('uuid', $assignmentUuid)
            ->where('school_id', $student->school_id)
            ->firstOrFail();

        $content = $this->submission[$assignmentUuid] ?? '';
        if (trim($content) === '') {
            $this->dispatch('toast', type: 'error', message: 'Please enter your submission.');

            return;
        }

        $cbt->submitAssignment($assignment, $student, ['content' => $content]);
        unset($this->submission[$assignmentUuid]);
        session()->flash('status', 'Assignment submitted.');
    }

    public function render(CbtService $cbt): mixed
    {
        $student = $this->currentStudent();
        abort_unless($student, 403);

        $student?->loadMissing('section.schoolClass');

        $openExams = $student ? $cbt->availableExamsForStudent($student) : collect();
        $examAccess = $openExams->mapWithKeys(
            fn ($exam) => [$exam->uuid => $cbt->examAccessForStudent($student, $exam)]
        );

        return view('livewire.student.student-learning', [
            'studentProfile' => $student,
            'exams' => $openExams,
            'completedExams' => $student ? $cbt->completedExamsForStudent($student) : collect(),
            'completedExamAccess' => $student
                ? collect($cbt->completedExamsForStudent($student))->mapWithKeys(
                    fn ($exam) => [$exam->uuid => $cbt->examAccessForStudent($student, $exam)]
                )
                : collect(),
            'examAccess' => $examAccess,
            'upcomingExams' => $student ? $cbt->upcomingExamsForStudent($student) : collect(),
            'examSummary' => $student ? $cbt->examVisibilitySummary($student) : ['open' => 0, 'upcoming' => 0, 'draft' => 0, 'wrong_section' => 0, 'reasons' => []],
            'materials' => $student ? $cbt->materialsForStudent($student) : collect(),
            'assignments' => $student ? $cbt->assignmentsForStudent($student) : collect(),
            'attempts' => $student
                ? \App\Models\CbtExamAttempt::where('student_id', $student->id)->with('exam')->latest()->limit(10)->get()
                : collect(),
        ]);
    }
}
