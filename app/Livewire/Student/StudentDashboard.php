<?php

namespace App\Livewire\Student;

use App\Services\StudentPortalService;
use App\Support\ResolvesStudent;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Dashboard')]
class StudentDashboard extends Component
{
    use ResolvesStudent;

    public function mount(): void
    {
        abort_unless($this->currentStudent(), 403);
    }

    public function render(StudentPortalService $portal): mixed
    {
        $student = $this->currentStudent();
        abort_unless($student, 403);

        $overview = $portal->dashboardOverview($student, auth()->user());

        return view('livewire.student.student-dashboard', [
            'overview' => $overview,
        ]);
    }
}
