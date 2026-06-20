<?php

namespace App\Livewire\Admin;

use App\Enums\StudentStatus;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Repositories\Contracts\StudentRepositoryInterface;
use App\Services\AcademicService;
use App\Services\SchoolSettingsService;
use App\Services\StudentService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Student Profile')]
class StudentProfile extends Component
{
    use WithFileUploads;

    public Student $student;

    public string $activeTab = 'overview';

    // Medical tab
    public string $blood_group = '';

    public string $allergies = '';

    public string $medical_conditions = '';

    public string $medical_notes = '';

    // Parent link
    public ?int $parent_user_id = null;

    // Document upload
    public string $doc_title = '';

    public string $doc_type = 'other';

    public $doc_file;

    // Promotion / transfer
    public ?int $promote_section_id = null;

    public ?int $transfer_section_id = null;

    public ?int $transfer_school_id = null;

    public string $transfer_notes = '';

    public ?int $promote_academic_year_id = null;

    public function mount(Student $student): void
    {
        $this->student = app(StudentRepositoryInterface::class)->findByUuid($student->uuid)
            ?? abort(404);
        $this->authorize('view', $this->student);
        $this->loadMedical();
        $this->parent_user_id = $this->student->parent?->user_id;
        $this->promote_section_id = $this->student->section_id;
    }

    protected function loadMedical(): void
    {
        $this->blood_group = $this->student->blood_group ?? '';
        $this->allergies = $this->student->allergies ?? '';
        $this->medical_conditions = $this->student->medical_conditions ?? '';
        $this->medical_notes = $this->student->medical_notes ?? '';
    }

    public function saveMedical(StudentService $service): void
    {
        $this->authorize('update', $this->student);
        $service->update($this->student, [
            'blood_group' => $this->blood_group,
            'allergies' => $this->allergies,
            'medical_conditions' => $this->medical_conditions,
            'medical_notes' => $this->medical_notes,
        ]);
        $this->student->refresh();
        $this->dispatch('toast', type: 'success', message: 'Medical information saved.');
    }

    public function linkParent(StudentService $service): void
    {
        $this->authorize('update', $this->student);
        $this->validate(['parent_user_id' => 'required|exists:users,id']);
        $service->linkParent($this->student, $this->parent_user_id);
        $this->student->refresh()->load('parent.user');
        $this->dispatch('toast', type: 'success', message: 'Parent linked.');
    }

    public function unlinkParent(StudentService $service): void
    {
        $this->authorize('update', $this->student);
        $service->unlinkParent($this->student);
        $this->parent_user_id = null;
        $this->student->refresh();
        $this->dispatch('toast', type: 'success', message: 'Parent unlinked.');
    }

    public function uploadDocument(StudentService $service): void
    {
        $this->authorize('update', $this->student);
        $this->validate([
            'doc_title' => 'required|string|max:255',
            'doc_type' => 'required|in:birth_certificate,report_card,medical,passport,other',
            'doc_file' => 'required|file|max:5120',
        ]);
        $service->uploadDocument($this->student, $this->doc_file, $this->doc_title, $this->doc_type);
        $this->reset('doc_title', 'doc_type', 'doc_file');
        $this->doc_type = 'other';
        $this->student->refresh()->load('documents.uploader');
        $this->dispatch('toast', type: 'success', message: 'Document uploaded.');
    }

    public function deleteDocument(string $uuid, StudentService $service): void
    {
        $this->authorize('update', $this->student);
        $doc = $this->student->documents->firstWhere('uuid', $uuid);
        if ($doc) {
            $service->deleteDocument($doc);
            $this->student->refresh()->load('documents.uploader');
        }
    }

    public function promoteStudent(StudentService $service): void
    {
        $this->authorize('promoteDemote', $this->student);
        $this->validate(['promote_section_id' => 'required|exists:sections,id']);
        $service->promote($this->student, $this->promote_section_id, $this->promote_academic_year_id);
        $this->student = app(StudentRepositoryInterface::class)->findByUuid($this->student->uuid);
        $this->dispatch('toast', type: 'success', message: 'Student promoted.');
    }

    public function transferStudent(StudentService $service): void
    {
        $this->authorize('update', $this->student);
        $service->transfer(
            $this->student,
            $this->transfer_section_id,
            $this->transfer_school_id,
            $this->transfer_notes
        );
        $this->student = app(StudentRepositoryInterface::class)->findByUuid($this->student->uuid);
        $this->dispatch('toast', type: 'success', message: 'Transfer recorded.');
    }

    public function approveRegistration(StudentService $service): void
    {
        $this->authorize('update', $this->student);
        $service->approveRegistration($this->student);
        $this->student->refresh();
        $this->dispatch('toast', type: 'success', message: 'Registration approved.');
    }

    public function restoreFromArchive(StudentService $service): void
    {
        $this->authorize('update', $this->student);
        $this->student = $service->restoreFromArchive($this->student);
        $this->dispatch('toast', type: 'success', message: 'Student is active again.');
    }

    public function restoreFromGraduation(StudentService $service): void
    {
        $this->authorize('update', $this->student);
        $this->student = $service->restoreFromGraduation($this->student);
        $this->dispatch('toast', type: 'success', message: 'Student is active again.');
    }

    public function routePrefix(): string
    {
        return auth()->user()->hasRole('teacher') ? 'teacher' : 'admin';
    }

    public function render(
        StudentRepositoryInterface $repo,
        SchoolSettingsService $settings,
        AcademicService $academic,
    ) {
        $school = $this->student->school ?? $settings->currentSchool();

        if ($school) {
            $academic->ensureDefaultSectionsForSchool($school);
        }

        $schoolId = $school?->id;

        return view('livewire.admin.student-profile', [
            'routePrefix' => $this->routePrefix(),
            'school' => $school,
            'sections' => $schoolId ? $repo->sectionsForSchool($schoolId) : collect(),
            'classes' => $schoolId
                ? SchoolClass::withoutGlobalScopes()
                    ->where('school_id', $schoolId)
                    ->with(['sections' => fn ($query) => $query->orderBy('name')])
                    ->orderBy('name')
                    ->get()
                : collect(),
            'parentUsers' => $schoolId
                ? User::where('school_id', $schoolId)->role('parent')->orderBy('name')->get()
                : collect(),
            'schools' => auth()->user()->isSuperAdmin()
                ? School::orderBy('name')->get()
                : collect(),
            'statuses' => StudentStatus::cases(),
        ]);
    }
}
