<?php

namespace App\Livewire\Admin;

use App\Enums\StudentStatus;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Repositories\Contracts\StudentRepositoryInterface;
use App\Services\AcademicService;
use App\Services\SchoolSettingsService;
use App\Services\StudentService;
use App\Services\TeacherAssignmentService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Students')]
class StudentsIndex extends Component
{
    use WithFileUploads, WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public string $sectionFilter = '';

    public string $classFilter = '';

    public string $genderFilter = '';

    public $importFile;

    public bool $showImportModal = false;

    /** @var list<string> */
    public array $selected = [];

    public bool $selectPage = false;

    public function mount(): void
    {
        $this->authorize('viewAny', Student::class);
    }

    public function updatingSearch(): void
    {
        $this->resetSelection();
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetSelection();
        $this->resetPage();
    }

    public function updatingSectionFilter(): void
    {
        $this->resetSelection();
        $this->resetPage();
    }

    public function updatingClassFilter(): void
    {
        $this->resetSelection();
        $this->resetPage();
    }

    public function updatingGenderFilter(): void
    {
        $this->resetSelection();
        $this->resetPage();
    }

    protected function resetSelection(): void
    {
        $this->selected = [];
        $this->selectPage = false;
    }

    public function updatedSelectPage(bool $value): void
    {
        if (! $value) {
            $this->selected = [];

            return;
        }

        $this->selected = $this->currentPageUuids();
    }

    public function updatedSelected(): void
    {
        $pageUuids = $this->currentPageUuids();
        $this->selectPage = ! empty($pageUuids)
            && count(array_intersect($pageUuids, $this->selected)) === count($pageUuids);
    }

    /** @return list<string> */
    protected function currentPageUuids(): array
    {
        $school = app(SchoolSettingsService::class)->currentSchool();
        if (! $school) {
            return [];
        }

        return app(StudentRepositoryInterface::class)
            ->paginateForSchool($school->id, $this->listFilters(), 15)
            ->getCollection()
            ->pluck('uuid')
            ->all();
    }

    /** @return array<string, mixed> */
    protected function listFilters(): array
    {
        $user = auth()->user();
        $assignments = app(TeacherAssignmentService::class);
        $teacherSectionIds = $user?->hasRole('teacher')
            ? $assignments->classTeacherSectionIdsForUser($user)
            : $assignments->sectionIdsForUser($user);

        return [
            'search' => $this->search,
            'status' => $this->statusFilter,
            'section_id' => $this->sectionFilter,
            'class_id' => $this->classFilter,
            'gender' => $this->genderFilter,
            'teacher_section_ids' => $teacherSectionIds,
        ];
    }

    public function bulkSuspend(StudentService $service, SchoolSettingsService $settings): void
    {
        $this->runBulk('suspend', $service, $settings);
    }

    public function bulkGraduate(StudentService $service, SchoolSettingsService $settings): void
    {
        $this->runBulk('graduate', $service, $settings);
    }

    public function bulkPromote(StudentService $service, SchoolSettingsService $settings): void
    {
        $this->runBulk('promote', $service, $settings);
    }

    public function bulkDemote(StudentService $service, SchoolSettingsService $settings): void
    {
        $this->runBulk('demote', $service, $settings);
    }

    public function bulkDelete(StudentService $service, SchoolSettingsService $settings): void
    {
        $this->runBulk('delete', $service, $settings);
    }

    protected function runBulk(string $action, StudentService $service, SchoolSettingsService $settings): void
    {
        $user = auth()->user();
        $isTeacher = $user?->hasRole('teacher') ?? false;

        if ($isTeacher) {
            abort_unless(in_array($action, ['promote', 'demote'], true), 403);
            abort_if(empty(app(TeacherAssignmentService::class)->classTeacherSectionIdsForUser($user)), 403);
        }

        $school = $settings->currentSchool();
        abort_unless($school, 404);

        if (empty($this->selected)) {
            $this->dispatch('toast', type: 'error', message: 'Select at least one student.');

            return;
        }

        $repo = app(StudentRepositoryInterface::class);
        $processed = 0;
        $skipped = 0;

        foreach ($this->selected as $uuid) {
            $student = $repo->findByUuid($uuid);
            if (! $student || $student->school_id !== $school->id) {
                $skipped++;

                continue;
            }

            $ok = match ($action) {
                'suspend' => $this->applyBulkSuspend($student, $service),
                'graduate' => $this->applyBulkGraduate($student, $service),
                'promote' => $this->applyBulkPromote($student, $service),
                'demote' => $this->applyBulkDemote($student, $service),
                'delete' => $this->applyBulkDelete($student, $service),
                default => false,
            };

            if ($ok) {
                $processed++;
            } else {
                $skipped++;
            }
        }

        $this->resetSelection();

        $label = match ($action) {
            'suspend' => 'suspended',
            'graduate' => 'graduated',
            'promote' => 'promoted',
            'demote' => 'demoted',
            'delete' => 'deleted',
            default => 'updated',
        };

        $message = "{$processed} student(s) {$label}";
        if ($skipped > 0) {
            $message .= ", {$skipped} skipped";
        }

        $this->dispatch('toast', type: $processed > 0 ? 'success' : 'error', message: $message.'.');
    }

    protected function applyBulkSuspend(Student $student, StudentService $service): bool
    {
        if ($student->status !== StudentStatus::Active || ! auth()->user()?->can('update', $student)) {
            return false;
        }

        $service->suspend($student);

        return true;
    }

    protected function applyBulkGraduate(Student $student, StudentService $service): bool
    {
        if ($student->status !== StudentStatus::Active || ! auth()->user()?->can('update', $student)) {
            return false;
        }

        $service->graduate($student);

        return true;
    }

    protected function applyBulkPromote(Student $student, StudentService $service): bool
    {
        if ($student->status !== StudentStatus::Active || ! auth()->user()?->can('promoteDemote', $student)) {
            return false;
        }

        try {
            $service->promoteToNextClass($student);

            return true;
        } catch (\Illuminate\Validation\ValidationException) {
            return false;
        }
    }

    protected function applyBulkDemote(Student $student, StudentService $service): bool
    {
        if ($student->status !== StudentStatus::Active || ! auth()->user()?->can('promoteDemote', $student)) {
            return false;
        }

        try {
            $service->demoteToPreviousClass($student);

            return true;
        } catch (\Illuminate\Validation\ValidationException) {
            return false;
        }
    }

    protected function applyBulkDelete(Student $student, StudentService $service): bool
    {
        if (! auth()->user()?->can('delete', $student)) {
            return false;
        }

        $service->permanentlyDelete($student);

        return true;
    }

    public function approveRegistration(string $uuid, StudentService $service): void
    {
        $student = app(StudentRepositoryInterface::class)->findByUuid($uuid);
        abort_unless($student, 404);
        $this->authorize('update', $student);
        $service->approveRegistration($student);
        $this->dispatch('toast', type: 'success', message: 'Registration approved. Admission number assigned.');
    }

    public function rejectRegistration(string $uuid, StudentService $service): void
    {
        $student = app(StudentRepositoryInterface::class)->findByUuid($uuid);
        abort_unless($student, 404);
        $this->authorize('delete', $student);
        $service->rejectRegistration($student);
        $this->dispatch('toast', type: 'success', message: 'Registration rejected.');
    }

    public function suspend(string $uuid, StudentService $service): void
    {
        $student = app(StudentRepositoryInterface::class)->findByUuid($uuid);
        abort_unless($student, 404);
        $this->authorize('update', $student);
        $service->suspend($student);
        $this->dispatch('toast', type: 'success', message: 'Student suspended.');
    }

    public function reactivate(string $uuid, StudentService $service): void
    {
        $student = app(StudentRepositoryInterface::class)->findByUuid($uuid);
        abort_unless($student, 404);
        $this->authorize('update', $student);
        $service->reactivate($student);
        $this->dispatch('toast', type: 'success', message: 'Student reactivated.');
    }

    public function graduate(string $uuid, StudentService $service): void
    {
        $student = app(StudentRepositoryInterface::class)->findByUuid($uuid);
        abort_unless($student, 404);
        $this->authorize('update', $student);
        $service->graduate($student);
        $this->dispatch('toast', type: 'success', message: 'Student marked as graduated.');
    }

    public function promoteStudent(string $uuid, StudentService $service): void
    {
        $student = app(StudentRepositoryInterface::class)->findByUuid($uuid);
        abort_unless($student, 404);
        $this->authorize('promoteDemote', $student);

        try {
            $student = $service->promoteToNextClass($student);
            $this->dispatch('toast', type: 'success', message: $this->gradeChangeMessage('Promoted', $student));
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->dispatch('toast', type: 'error', message: collect($e->errors())->flatten()->first() ?? 'Could not promote student.');
        }
    }

    public function demoteStudent(string $uuid, StudentService $service): void
    {
        $student = app(StudentRepositoryInterface::class)->findByUuid($uuid);
        abort_unless($student, 404);
        $this->authorize('promoteDemote', $student);

        try {
            $student = $service->demoteToPreviousClass($student);
            $this->dispatch('toast', type: 'success', message: $this->gradeChangeMessage('Demoted', $student));
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->dispatch('toast', type: 'error', message: collect($e->errors())->flatten()->first() ?? 'Could not demote student.');
        }
    }

    protected function gradeChangeMessage(string $verb, Student $student): string
    {
        $student->loadMissing('section.schoolClass');
        $placement = $student->section
            ? trim(($student->section->schoolClass?->name ?? '').' — '.$student->section->name, ' —')
            : 'new class';

        return "{$verb} to {$placement}.";
    }

    public function archive(string $uuid, StudentService $service): void
    {
        $student = app(StudentRepositoryInterface::class)->findByUuid($uuid);
        abort_unless($student, 404);
        $this->authorize('delete', $student);
        $service->archive($student);
        $this->dispatch('toast', type: 'success', message: 'Student archived.');
    }

    public function deleteStudent(string $uuid, StudentService $service): void
    {
        $student = app(StudentRepositoryInterface::class)->findByUuid($uuid);
        abort_unless($student, 404);
        $this->authorize('delete', $student);
        abort_if(auth()->user()?->hasRole('teacher'), 403);
        $service->permanentlyDelete($student);
        $this->dispatch('toast', type: 'success', message: 'Student deleted permanently.');
    }

    public function restoreFromArchive(string $uuid, StudentService $service): void
    {
        $student = app(StudentRepositoryInterface::class)->findByUuid($uuid);
        abort_unless($student, 404);
        $this->authorize('update', $student);
        $service->restoreFromArchive($student);
        $this->dispatch('toast', type: 'success', message: 'Student is active again.');
    }

    public function restoreFromGraduation(string $uuid, StudentService $service): void
    {
        $student = app(StudentRepositoryInterface::class)->findByUuid($uuid);
        abort_unless($student, 404);
        $this->authorize('update', $student);
        $service->restoreFromGraduation($student);
        $this->dispatch('toast', type: 'success', message: 'Student is active again.');
    }

    public function importStudents(StudentService $service, SchoolSettingsService $settings): void
    {
        $this->authorize('create', Student::class);
        $school = $settings->currentSchool();
        abort_unless($school, 403);

        $this->validate(['importFile' => 'required|file|mimes:csv,txt|max:5120']);

        $path = $this->importFile->getRealPath();
        $result = $service->importFromCsv($school, $path);

        $this->reset('importFile', 'showImportModal');
        $message = "Imported {$result['imported']} students.";
        if (count($result['errors'])) {
            $message .= ' '.count($result['errors']).' errors.';
        }
        $this->dispatch('toast', type: 'success', message: $message);
    }

    public function studentRoutePrefix(): string
    {
        return auth()->user()->hasRole('teacher') ? 'teacher' : 'admin';
    }

    public function render(
        StudentRepositoryInterface $repo,
        SchoolSettingsService $settings,
        TeacherAssignmentService $teacherAssignments,
        AcademicService $academic,
    ) {
        $school = $settings->currentSchool();
        $user = auth()->user();
        $isTeacher = $user?->hasRole('teacher') ?? false;
        $classTeacherSectionIds = $teacherAssignments->classTeacherSectionIdsForUser($user);
        $teacherSectionIds = $isTeacher ? $classTeacherSectionIds : $teacherAssignments->sectionIdsForUser($user);
        $canBulkPromoteDemote = $isTeacher
            ? ! empty($classTeacherSectionIds)
            : ($user?->can('students.edit') ?? false);
        $canBulkAdminActions = ! $isTeacher && (
            ($user?->can('students.edit') ?? false) || ($user?->can('students.delete') ?? false)
        );

        if ($school) {
            $academic->ensureDefaultSectionsForSchool($school);
        }

        return view('livewire.admin.students-index', [
            'routePrefix' => $this->studentRoutePrefix(),
            'isTeacher' => $isTeacher,
            'canBulkActions' => $canBulkPromoteDemote || $canBulkAdminActions,
            'canBulkPromoteDemote' => $canBulkPromoteDemote,
            'canBulkAdminActions' => $canBulkAdminActions,
            'students' => $school
                ? $repo->paginateForSchool($school->id, $this->listFilters())
                : Student::withoutGlobalScopes()->whereRaw('0 = 1')->paginate(15),
            'sections' => $school
                ? $repo->sectionsForSchool($school->id, $teacherSectionIds)
                : collect(),
            'classes' => $school
                ? ($isTeacher
                    ? $teacherAssignments->classesForClassTeacher($school->id, $user)
                    : SchoolClass::withoutGlobalScopes()->where('school_id', $school->id)->orderBy('name')->get())
                : collect(),
            'statuses' => StudentStatus::cases(),
            'pendingCount' => $school && ! $isTeacher
                ? $repo->countByStatus($school->id, StudentStatus::PendingApproval->value)
                : 0,
            'archivedCount' => $school
                ? $repo->countByStatusForSections($school->id, StudentStatus::Archived->value, $teacherSectionIds)
                : 0,
        ]);
    }
}
