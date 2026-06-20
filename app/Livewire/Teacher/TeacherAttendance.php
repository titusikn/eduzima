<?php

namespace App\Livewire\Teacher;

use App\Enums\AttendanceStatus;
use App\Models\AttendanceQrSession;
use App\Services\AttendanceService;
use App\Services\SchoolSettingsService;
use App\Services\TeacherAssignmentService;
use App\Services\TeacherPortalService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Attendance')]
class TeacherAttendance extends Component
{
    public ?int $section_id = null;

    public string $date = '';

    /** @var array<int, string> */
    public array $records = [];

    public string $mode = 'manual';

    public ?string $activeQrUuid = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('attendance.manage'), 403);
        $this->date = now()->toDateString();
    }

    public function updatedSectionId(): void
    {
        $this->loadGrid();
    }

    public function updatedDate(): void
    {
        $this->loadGrid();
    }

    public function loadGrid(): void
    {
        if (! $this->section_id) {
            $this->records = [];

            return;
        }

        $grid = app(TeacherPortalService::class)->attendanceGrid(
            $this->section_id,
            $this->date,
            auth()->user(),
        );
        $this->records = $grid['records'];
    }

    public function markAllPresent(): void
    {
        foreach (array_keys($this->records) as $studentId) {
            $this->records[$studentId] = AttendanceStatus::Present->value;
        }
    }

    public function save(TeacherPortalService $portal, TeacherAssignmentService $assignments): void
    {
        $teacher = $assignments->teacherForUser(auth()->user());
        abort_unless($teacher && $this->section_id, 404);

        $this->validate([
            'section_id' => 'required|exists:sections,id',
            'date' => 'required|date',
        ]);

        $portal->saveAttendance($this->section_id, $this->date, $this->records, auth()->user());
        $this->dispatch('toast', type: 'success', message: 'Attendance saved.');
    }

    public function createQrSession(AttendanceService $attendance, SchoolSettingsService $settings, TeacherAssignmentService $assignments): void
    {
        $school = $settings->currentSchool();
        abort_unless($school && $this->section_id, 404);
        abort_unless($assignments->canAccessSection(auth()->user(), $this->section_id), 403);

        $session = $attendance->createQrSession($school, $this->section_id, $this->date, auth()->user());
        $this->activeQrUuid = $session->uuid;
        $this->mode = 'qr';
        $this->dispatch('toast', type: 'success', message: 'QR check-in ready. Display for students to scan.');
    }

    public function render(TeacherAssignmentService $assignments, SchoolSettingsService $settings): mixed
    {
        $school = $settings->currentSchool();
        $sections = $school
            ? $assignments->sectionsForUser($school->id, auth()->user())
            : collect();

        if (! $this->section_id && $sections->count() === 1) {
            $this->section_id = $sections->first()->id;
            $this->loadGrid();
        }

        $students = collect();
        if ($this->section_id && $this->records !== []) {
            $grid = app(TeacherPortalService::class)->attendanceGrid(
                $this->section_id,
                $this->date,
                auth()->user(),
            );
            $students = $grid['students'];
        } elseif ($this->section_id) {
            $this->loadGrid();
            $grid = app(TeacherPortalService::class)->attendanceGrid(
                $this->section_id,
                $this->date,
                auth()->user(),
            );
            $students = $grid['students'];
        }

        $school = $settings->currentSchool();
        $activeQr = ($school && $this->activeQrUuid)
            ? AttendanceQrSession::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->where('uuid', $this->activeQrUuid)
                ->first()
            : null;

        return view('livewire.teacher.teacher-attendance', [
            'sections' => $sections,
            'students' => $students,
            'statuses' => AttendanceStatus::cases(),
            'activeQr' => $activeQr,
        ]);
    }
}
