<?php

namespace App\Livewire\Student;

use App\Services\HomeworkService;
use App\Support\ResolvesStudent;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Homework')]
class StudentHomework extends Component
{
    use ResolvesStudent;

    /** @var array<string, string> */
    public array $answers = [];

    public function mount(): void
    {
        abort_unless($this->currentStudent(), 403);
    }

    public function submit(string $assignmentUuid, HomeworkService $homework): void
    {
        $student = $this->currentStudent();
        abort_unless($student, 403);

        $hw = \App\Models\HomeworkAssignment::withoutGlobalScopes()
            ->where('uuid', $assignmentUuid)
            ->where('school_id', $student->school_id)
            ->where('section_id', $student->section_id)
            ->where('is_published', true)
            ->firstOrFail();

        $content = $this->answers[$assignmentUuid] ?? '';
        $homework->submitHomework($hw, $student, $content);
        unset($this->answers[$assignmentUuid]);
        $this->dispatch('toast', type: 'success', message: 'Homework submitted.');
    }

    public function render(HomeworkService $homework): mixed
    {
        $student = $this->currentStudent();
        abort_unless($student, 403);

        $student->loadMissing('section.schoolClass');

        return view('livewire.student.student-homework', [
            'student' => $student,
            'assignments' => $homework->publishedForStudent($student),
        ]);
    }
}
