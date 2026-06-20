<?php

namespace App\Livewire\Teacher;

use App\Services\SchoolSettingsService;
use App\Services\TeacherAssignmentService;
use App\Services\TeacherPortalService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Teacher Dashboard')]
class TeacherDashboard extends Component
{
    public function mount(): void
    {
        abort_unless(auth()->user()?->hasRole('teacher'), 403);
    }

    public function render(
        TeacherPortalService $portal,
        TeacherAssignmentService $assignments,
        SchoolSettingsService $settings,
    ): mixed {
        $teacher = $assignments->teacherForUser(auth()->user());
        $overview = $teacher
            ? $portal->dashboardOverview($teacher, auth()->user())
            : null;

        return view('livewire.teacher.teacher-dashboard', [
            'teacher' => $teacher,
            'overview' => $overview,
            'school' => $settings->currentSchool(),
        ]);
    }
}
