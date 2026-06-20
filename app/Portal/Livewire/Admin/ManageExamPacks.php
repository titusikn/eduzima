<?php

namespace App\Portal\Livewire\Admin;

use App\Portal\Enums\PortalExamType;
use App\Portal\Models\PortalExamCategory;
use App\Portal\Models\PortalExamPack;
use App\Portal\Models\PortalExamSubject;
use App\Portal\Services\PortalCbtExamService;
use App\Portal\Services\PortalPostUtmeService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.portal')]
#[Title('Manage Exams')]
class ManageExamPacks extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $showForm = false;

    public ?string $editingUuid = null;

    public string $category_id = '';

    public string $university_id = '';

    public string $faculty_id = '';

    public string $department_id = '';

    public string $subject_id = '';

    public string $title = '';

    public string $year = '';

    public string $slug = '';

    public string $description = '';

    public string $instructions = '';

    public string $starts_at = '';

    public string $ends_at = '';

    public int $duration_minutes = 60;

    public string $questions_to_serve = '';

    public int $max_attempts = 1;

    public int $retake_period_hours = 0;

    public int $pass_mark = 50;

    public int $warning_limit = 3;

    public bool $auto_submit_on_warnings = true;

    public bool $require_fullscreen = true;

    public bool $shuffle_questions = true;

    public bool $shuffle_options = true;

    public bool $is_published = false;

    public bool $requires_entitlement = false;

    public function mount(): void
    {
        abort_unless(auth('portal')->user()?->hasPortalPermission('exams.manage'), 403);
    }

    public function updatedCategoryId(): void
    {
        if (! $this->isPostUtmeMockCategory()) {
            $this->university_id = '';
            $this->faculty_id = '';
            $this->department_id = '';
        }
    }

    public function updatedUniversityId(): void
    {
        $this->faculty_id = '';
        $this->department_id = '';
    }

    public function updatedFacultyId(): void
    {
        $this->department_id = '';
    }

    public function isPostUtmeMockCategory(): bool
    {
        if ($this->category_id === '') {
            return false;
        }

        return PortalExamCategory::query()
            ->where('id', (int) $this->category_id)
            ->where('slug', 'post-utme-mock')
            ->exists();
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(string $uuid): void
    {
        $pack = PortalExamPack::query()->where('uuid', $uuid)->firstOrFail();
        $this->editingUuid = $pack->uuid;
        $this->category_id = $pack->category_id ? (string) $pack->category_id : '';
        $this->university_id = $pack->university_id ? (string) $pack->university_id : '';
        $this->faculty_id = $pack->faculty_id ? (string) $pack->faculty_id : '';
        $this->department_id = $pack->department_id ? (string) $pack->department_id : '';
        $this->subject_id = $pack->subject_id ? (string) $pack->subject_id : '';
        $this->title = $pack->title;
        $this->year = $pack->year !== null ? (string) $pack->year : '';
        $this->slug = $pack->slug;
        $this->description = (string) $pack->description;
        $this->instructions = (string) $pack->instructions;
        $this->starts_at = $pack->starts_at?->format('Y-m-d\TH:i') ?? '';
        $this->ends_at = $pack->ends_at?->format('Y-m-d\TH:i') ?? '';
        $this->duration_minutes = $pack->duration_minutes;
        $this->questions_to_serve = $pack->questions_to_serve !== null ? (string) $pack->questions_to_serve : '';
        $this->max_attempts = $pack->max_attempts;
        $this->retake_period_hours = $pack->retake_period_hours;
        $this->pass_mark = $pack->pass_mark;
        $this->warning_limit = $pack->warning_limit;
        $this->auto_submit_on_warnings = $pack->auto_submit_on_warnings;
        $this->require_fullscreen = $pack->require_fullscreen;
        $this->shuffle_questions = $pack->shuffle_questions;
        $this->shuffle_options = $pack->shuffle_options;
        $this->is_published = $pack->is_published;
        $this->requires_entitlement = $pack->requires_entitlement;
        $this->showForm = true;
    }

    public function save(PortalCbtExamService $service): void
    {
        $this->validate([
            'title' => 'required|string|max:200',
            'year' => [
                'nullable',
                Rule::excludeIf(fn () => $this->year === ''),
                'integer',
                'min:1990',
                'max:2100',
            ],
            'category_id' => [
                'nullable',
                Rule::excludeIf(fn () => $this->category_id === ''),
                'integer',
                Rule::exists(PortalExamCategory::class, 'id'),
            ],
            'university_id' => [
                Rule::requiredIf(fn () => $this->isPostUtmeMockCategory()),
                Rule::excludeIf(fn () => $this->university_id === ''),
                'integer',
                Rule::exists(\App\Portal\Models\PortalUniversity::class, 'id'),
            ],
            'faculty_id' => [
                'nullable',
                Rule::excludeIf(fn () => $this->faculty_id === ''),
                'integer',
                Rule::exists(\App\Portal\Models\PortalFaculty::class, 'id'),
            ],
            'department_id' => [
                'nullable',
                Rule::excludeIf(fn () => $this->department_id === ''),
                'integer',
                Rule::exists(\App\Portal\Models\PortalDepartment::class, 'id'),
            ],
            'subject_id' => [
                'nullable',
                Rule::excludeIf(fn () => $this->subject_id === ''),
                'integer',
                Rule::exists(PortalExamSubject::class, 'id'),
            ],
            'duration_minutes' => 'required|integer|min:5|max:600',
            'questions_to_serve' => [
                'nullable',
                Rule::excludeIf(fn () => $this->questions_to_serve === ''),
                'integer',
                'min:1',
                'max:500',
            ],
            'max_attempts' => 'required|integer|min:1|max:99',
            'pass_mark' => 'required|integer|min:0|max:100',
            'warning_limit' => 'required|integer|min:1|max:20',
        ]);

        $categoryId = $this->category_id !== '' ? (int) $this->category_id : null;
        $universityId = $this->isPostUtmeMockCategory() && $this->university_id !== '' ? (int) $this->university_id : null;
        $facultyId = $this->isPostUtmeMockCategory() && $this->faculty_id !== '' ? (int) $this->faculty_id : null;
        $departmentId = $this->isPostUtmeMockCategory() && $this->department_id !== '' ? (int) $this->department_id : null;
        $subjectId = $this->subject_id !== '' ? (int) $this->subject_id : null;
        $questionsToServe = $this->questions_to_serve !== '' ? (int) $this->questions_to_serve : null;

        $existing = $this->editingUuid
            ? PortalExamPack::query()->where('uuid', $this->editingUuid)->first()
            : null;

        $service->savePack([
            'category_id' => $categoryId,
            'university_id' => $universityId,
            'faculty_id' => $facultyId,
            'department_id' => $departmentId,
            'subject_id' => $subjectId,
            'exam_type' => PortalExamType::Mock->value,
            'title' => $this->title,
            'slug' => $this->slug,
            'year' => $this->year !== '' ? (int) $this->year : null,
            'description' => $this->description,
            'instructions' => $this->instructions,
            'starts_at' => $this->starts_at ?: null,
            'ends_at' => $this->ends_at ?: null,
            'duration_minutes' => $this->duration_minutes,
            'questions_to_serve' => $questionsToServe,
            'max_attempts' => $this->max_attempts,
            'retake_period_hours' => $this->retake_period_hours,
            'pass_mark' => $this->pass_mark,
            'warning_limit' => $this->warning_limit,
            'auto_submit_on_warnings' => $this->auto_submit_on_warnings,
            'require_fullscreen' => $this->require_fullscreen,
            'shuffle_questions' => $this->shuffle_questions,
            'shuffle_options' => $this->shuffle_options,
            'is_published' => $this->is_published,
            'requires_entitlement' => $this->requires_entitlement,
        ], $existing);

        $this->resetForm();
        session()->flash('status', 'Exam saved.');
    }

    public function delete(string $uuid): void
    {
        PortalExamPack::query()->where('uuid', $uuid)->firstOrFail()->delete();
        session()->flash('status', 'Exam deleted.');
    }

    protected function resetForm(): void
    {
        $this->showForm = false;
        $this->editingUuid = null;
        $this->reset([
            'category_id', 'university_id', 'faculty_id', 'department_id', 'subject_id', 'title', 'year', 'slug', 'description', 'instructions',
            'starts_at', 'ends_at', 'questions_to_serve',
        ]);
        $this->category_id = '';
        $this->university_id = '';
        $this->faculty_id = '';
        $this->department_id = '';
        $this->subject_id = '';
        $this->questions_to_serve = '';
        $this->duration_minutes = 60;
        $this->max_attempts = 1;
        $this->retake_period_hours = 0;
        $this->pass_mark = 50;
        $this->warning_limit = 3;
        $this->auto_submit_on_warnings = true;
        $this->require_fullscreen = true;
        $this->shuffle_questions = true;
        $this->shuffle_options = true;
        $this->is_published = false;
        $this->requires_entitlement = false;
    }

    public function render(PortalCbtExamService $service, PortalPostUtmeService $postUtme): mixed
    {
        $universityId = $this->university_id !== '' ? (int) $this->university_id : null;
        $facultyId = $this->faculty_id !== '' ? (int) $this->faculty_id : null;

        return view('portal.livewire.admin.exam-packs', [
            'packs' => $service->paginatePacks(['search' => $this->search]),
            'categories' => PortalExamCategory::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'subjects' => PortalExamSubject::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'universities' => $postUtme->activeUniversities(),
            'faculties' => $postUtme->facultiesForUniversity($universityId),
            'departments' => $postUtme->departmentsForFaculty($facultyId),
        ]);
    }
}
