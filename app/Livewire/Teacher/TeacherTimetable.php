<?php

namespace App\Livewire\Teacher;

use App\Services\TeacherAssignmentService;
use App\Services\TeacherPortalService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Timetable')]
class TeacherTimetable extends Component
{
    public ?int $section_filter = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->hasRole('teacher'), 403);
    }

    public function render(TeacherPortalService $portal, TeacherAssignmentService $assignments): mixed
    {
        $teacher = $assignments->teacherForUser(auth()->user());
        $timetableSlots = $teacher
            ? $portal->timetableForTeacher($teacher, $this->section_filter)
            : collect();
        $grid = $portal->timetableGrid($timetableSlots);

        return view('livewire.teacher.teacher-timetable', [
            'teacher' => $teacher,
            'sections' => $teacher
                ? $assignments->sectionsForUser($teacher->school_id, auth()->user())
                : collect(),
            'timetableSlots' => $timetableSlots,
            'grid' => $grid,
        ]);
    }
}
