<?php

namespace App\Livewire\Student;

use App\Services\AcademicService;
use App\Services\SchoolSettingsService;
use App\Services\TimetableSchedulingService;
use App\Support\ResolvesStudent;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('My Timetable')]
class StudentTimetable extends Component
{
    use ResolvesStudent;

    public function mount(): void
    {
        abort_unless($this->currentStudent(), 403);
    }

    public function render(
        AcademicService $academic,
        TimetableSchedulingService $scheduler,
        SchoolSettingsService $settings,
    ): mixed {
        $student = $this->currentStudent();
        $school = $settings->currentSchool();
        $ttSettings = $school ? $scheduler->settingsForSchool($school->id) : null;

        $entries = $student
            ? $academic->getTimetableForSection($student->section_id)
            : collect();

        $grid = $scheduler->buildGrid($entries, $ttSettings);

        return view('livewire.student.student-timetable', [
            'student' => $student,
            'entries' => $entries,
            'grid' => $grid,
        ]);
    }
}
