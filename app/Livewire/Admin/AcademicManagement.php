<?php

namespace App\Livewire\Admin;

use App\Models\AcademicSession;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Department;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Services\AcademicService;
use App\Services\SchoolSettingsService;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Academic Management')]
class AcademicManagement extends Component
{
    use WithPagination;

    #[Url]
    public string $tab = 'classes';

    public string $search = '';

    public string $filterYear = '';

    public string $filterClass = '';

    public string $filterDepartment = '';

    public string $filterActive = '';

    public array $selected = [];

    public bool $showForm = false;

    public ?string $editingUuid = null;

    public string $form_name = '';

    public string $form_code = '';

    public string $form_description = '';

    public string $form_start_date = '';

    public string $form_end_date = '';

    public bool $form_is_current = false;

    public bool $form_is_active = true;

    public string $form_capacity = '40';

    public string $form_room = '';

    public ?int $form_academic_year_id = null;

    public ?int $form_class_id = null;

    public ?int $form_department_id = null;

    /** @var list<int> */
    public array $form_class_ids = [];

    public ?int $form_class_teacher_id = null;

    public string $form_start_time = '';

    public string $form_end_time = '';

    public ?int $assignment_section_id = null;

    public array $assignment_rows = [];

    /** @var list<array{section_id: int|string, teacher_id: int|string}> */
    public array $subject_teacher_rows = [];

    public ?int $timetable_section_id = null;

    public ?int $timetable_term_id = null;

    public ?int $timetable_session_id = null;

    public function mount(): void
    {
        $this->authorize('viewAny', AcademicYear::class);
    }

    public function updatedTab(): void
    {
        $this->resetPage();
        $this->resetForm();
        $this->selected = [];
        $this->search = '';
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilterYear(): void
    {
        $this->resetPage();
    }

    public function updatedFilterClass(): void
    {
        $this->resetPage();
    }

    public function updatedFilterDepartment(): void
    {
        $this->resetPage();
    }

    public function updatedTimetableSectionId(): void
    {
        // Re-render timetable grid
    }

    public function openCreate(): void
    {
        $this->authorize('create', AcademicYear::class);
        $this->resetForm();
        if ($this->tab === 'subjects') {
            $this->subject_teacher_rows = [['section_id' => '', 'teacher_id' => '']];
        }
        $this->showForm = true;
    }

    public function openEdit(string $uuid): void
    {
        $school = app(SchoolSettingsService::class)->currentSchool();
        abort_unless($school, 404);

        $service = app(AcademicService::class);
        $record = match ($this->tab) {
            'years' => $service->findByUuid(AcademicYear::class, $uuid, $school->id),
            'sessions' => $service->findByUuid(AcademicSession::class, $uuid, $school->id),
            'terms' => $service->findByUuid(AcademicTerm::class, $uuid, $school->id),
            'departments' => $service->findByUuid(Department::class, $uuid, $school->id),
            'subjects' => $service->findByUuid(Subject::class, $uuid, $school->id),
            'classes' => $service->findByUuid(SchoolClass::class, $uuid, $school->id),
            'sections' => $service->findByUuid(Section::class, $uuid, $school->id),
            default => null,
        };

        abort_unless($record, 404);
        $this->authorize('update', $record);

        $this->editingUuid = $uuid;
        $this->form_name = $record->name;
        $this->form_code = $record->code ?? '';
        $this->form_description = $record->description ?? '';
        $this->form_is_active = $record->is_active ?? true;
        $this->form_capacity = (string) ($record->capacity ?? 40);
        $this->form_room = $record->room ?? '';

        if ($record instanceof AcademicYear) {
            $this->form_start_date = $record->start_date?->format('Y-m-d') ?? '';
            $this->form_end_date = $record->end_date?->format('Y-m-d') ?? '';
            $this->form_is_current = $record->is_current;
        }

        if ($record instanceof AcademicSession) {
            $this->form_start_time = $record->formattedStartTime() ?? '';
            $this->form_end_time = $record->formattedEndTime() ?? '';
            $this->form_is_active = $record->is_active;
        }

        if ($record instanceof AcademicTerm) {
            $this->form_academic_year_id = $record->academic_year_id;
            $this->form_start_date = $record->startDateForInput();
            $this->form_end_date = $record->endDateForInput();
            $this->form_is_current = $record->is_current;
        }

        if ($record instanceof Subject) {
            $record->load('schoolClasses');
            $this->form_department_id = $record->department_id;
            $this->form_class_ids = $record->schoolClasses->pluck('id')->map(fn ($id) => (int) $id)->all();
            $this->loadSubjectTeacherRows($record);
        }

        if ($record instanceof Section) {
            $this->form_class_id = $record->class_id;
            $this->form_class_teacher_id = $record->class_teacher_id;
        }

        $this->showForm = true;
    }

    public function save(AcademicService $service, SchoolSettingsService $settings): void
    {
        $school = $settings->currentSchool();
        abort_unless($school, 404);

        $record = null;

        if ($this->editingUuid) {
            $record = match ($this->tab) {
                'years' => $service->findByUuid(AcademicYear::class, $this->editingUuid, $school->id),
                'sessions' => $service->findByUuid(AcademicSession::class, $this->editingUuid, $school->id),
                'terms' => $service->findByUuid(AcademicTerm::class, $this->editingUuid, $school->id),
                'departments' => $service->findByUuid(Department::class, $this->editingUuid, $school->id),
                'subjects' => $service->findByUuid(Subject::class, $this->editingUuid, $school->id),
                'classes' => $service->findByUuid(SchoolClass::class, $this->editingUuid, $school->id),
                'sections' => $service->findByUuid(Section::class, $this->editingUuid, $school->id),
                default => null,
            };
            abort_unless($record, 404);
            $this->authorize('update', $record);
        } else {
            $this->authorize('create', AcademicYear::class);
        }

        $this->validate($this->formRules());

        $savedSubject = null;

        match ($this->tab) {
            'years' => $service->saveYear($school, [
                'name' => $this->form_name,
                'start_date' => $this->form_start_date,
                'end_date' => $this->form_end_date,
                'is_current' => $this->form_is_current,
            ], $record ?? null),
            'sessions' => $service->saveSession($school, [
                'name' => $this->form_name,
                'start_time' => $this->form_start_time ?: null,
                'end_time' => $this->form_end_time ?: null,
                'description' => $this->form_description,
                'is_active' => $this->form_is_active,
            ], $record ?? null),
            'terms' => $service->saveTerm($school, [
                'academic_year_id' => $this->form_academic_year_id,
                'name' => $this->form_name,
                'start_date' => $this->form_start_date,
                'end_date' => $this->form_end_date,
                'is_current' => $this->form_is_current,
                'description' => $this->form_description,
            ], $record ?? null),
            'departments' => $service->saveDepartment($school, [
                'name' => $this->form_name,
                'code' => $this->form_code,
                'description' => $this->form_description,
                'is_active' => $this->form_is_active,
            ], $record ?? null),
            'subjects' => $savedSubject = $service->saveSubject($school, [
                'name' => $this->form_name,
                'code' => $this->form_code,
                'department_id' => $this->form_department_id,
                'description' => $this->form_description,
                'is_active' => $this->form_is_active,
                'class_ids' => $this->form_class_ids,
            ], $record ?? null),
            'classes' => $service->saveClass($school, [
                'name' => $this->form_name,
                'code' => $this->form_code,
                'capacity' => (int) $this->form_capacity,
                'description' => $this->form_description,
            ], $record ?? null),
            'sections' => $service->saveSection($school, [
                'class_id' => $this->form_class_id,
                'name' => $this->form_name,
                'room' => $this->form_room,
                'capacity' => (int) $this->form_capacity,
                'class_teacher_id' => $this->form_class_teacher_id,
            ], $record ?? null),
            default => null,
        };

        if ($this->tab === 'subjects' && $savedSubject) {
            try {
                $service->syncSubjectTeacherAssignments($savedSubject, $this->subject_teacher_rows);
            } catch (\RuntimeException $e) {
                $this->addError('subject_teacher_rows', $e->getMessage());

                return;
            }
        }

        $this->resetForm();
        $this->dispatch('toast', type: 'success', message: 'Saved successfully.');
    }

    public function delete(string $uuid, AcademicService $service, SchoolSettingsService $settings): void
    {
        $school = $settings->currentSchool();
        abort_unless($school, 404);

        [$modelClass, $deleteFn] = match ($this->tab) {
            'years' => [AcademicYear::class, fn ($r) => $r->delete()],
            'sessions' => [AcademicSession::class, fn ($r) => $service->deleteSession($school, $r)],
            'terms' => [AcademicTerm::class, fn ($r) => $service->deleteTerm($school, $r)],
            'departments' => [Department::class, fn ($r) => $r->delete()],
            'subjects' => [Subject::class, fn ($r) => $r->delete()],
            'classes' => [SchoolClass::class, fn ($r) => $r->delete()],
            'sections' => [Section::class, fn ($r) => $r->delete()],
            default => [null, null],
        };

        abort_unless($modelClass, 404);
        $record = $service->findByUuid($modelClass, $uuid, $school->id);
        abort_unless($record, 404);
        $this->authorize('delete', $record);
        $deleteFn($record);

        $this->dispatch('toast', type: 'success', message: 'Deleted.');
    }

    public function bulkDelete(AcademicService $service, SchoolSettingsService $settings): void
    {
        $this->authorize('create', AcademicYear::class);
        $school = $settings->currentSchool();
        abort_unless($school && count($this->selected) > 0, 404);

        $modelClass = match ($this->tab) {
            'years' => AcademicYear::class,
            'sessions' => AcademicSession::class,
            'terms' => AcademicTerm::class,
            'departments' => Department::class,
            'subjects' => Subject::class,
            'classes' => SchoolClass::class,
            'sections' => Section::class,
            default => null,
        };

        abort_unless($modelClass, 404);

        if ($this->tab === 'sessions') {
            foreach ($this->selected as $uuid) {
                $session = $service->findByUuid(AcademicSession::class, $uuid, $school->id);
                if ($session) {
                    $service->deleteSession($school, $session);
                }
            }
        } elseif ($this->tab === 'terms') {
            foreach ($this->selected as $uuid) {
                $term = $service->findByUuid(AcademicTerm::class, $uuid, $school->id);
                if ($term) {
                    $service->deleteTerm($school, $term);
                }
            }
        } else {
            $service->bulkDelete($modelClass, $school->id, $this->selected);
        }

        $this->selected = [];
        $this->dispatch('toast', type: 'success', message: 'Bulk delete completed.');
    }

    public function loadAssignments(AcademicService $service, SchoolSettingsService $settings): void
    {
        if (! $this->assignment_section_id) {
            $this->assignment_rows = [];

            return;
        }

        $school = $settings->currentSchool();
        $section = Section::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('id', $this->assignment_section_id)
            ->with('subjects')
            ->first();

        if (! $section) {
            $this->assignment_rows = [['subject_id' => '', 'teacher_id' => '']];

            return;
        }

        $this->assignment_rows = $section->subjects->map(fn ($s) => [
            'subject_id' => $s->id,
            'teacher_id' => $s->pivot->teacher_id,
        ])->all() ?: [['subject_id' => '', 'teacher_id' => '']];
    }

    public function updatedAssignmentSectionId(): void
    {
        $this->loadAssignments(app(AcademicService::class), app(SchoolSettingsService::class));
    }

    public function addAssignmentRow(): void
    {
        $this->assignment_rows[] = ['subject_id' => '', 'teacher_id' => ''];
    }

    public function removeAssignmentRow(int $index): void
    {
        unset($this->assignment_rows[$index]);
        $this->assignment_rows = array_values($this->assignment_rows) ?: [['subject_id' => '', 'teacher_id' => '']];
    }

    public function addSubjectTeacherRow(): void
    {
        $this->subject_teacher_rows[] = ['section_id' => '', 'teacher_id' => ''];
    }

    public function removeSubjectTeacherRow(int $index): void
    {
        unset($this->subject_teacher_rows[$index]);
        $this->subject_teacher_rows = array_values($this->subject_teacher_rows) ?: [['section_id' => '', 'teacher_id' => '']];
    }

    protected function loadSubjectTeacherRows(Subject $subject): void
    {
        $classIds = $subject->schoolClasses->pluck('id')->all();

        if ($classIds === []) {
            $this->subject_teacher_rows = [['section_id' => '', 'teacher_id' => '']];

            return;
        }

        $rows = DB::table('section_subject')
            ->join('sections', 'sections.id', '=', 'section_subject.section_id')
            ->where('section_subject.subject_id', $subject->id)
            ->whereIn('sections.class_id', $classIds)
            ->orderBy('sections.name')
            ->get(['section_subject.section_id', 'section_subject.teacher_id']);

        $this->subject_teacher_rows = $rows->map(fn ($row) => [
            'section_id' => $row->section_id,
            'teacher_id' => $row->teacher_id ?? '',
        ])->all() ?: [['section_id' => '', 'teacher_id' => '']];
    }

    public function saveAssignments(AcademicService $service, SchoolSettingsService $settings): void
    {
        $this->authorize('create', AcademicYear::class);
        $school = $settings->currentSchool();
        abort_unless($school && $this->assignment_section_id, 404);

        $section = Section::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('id', $this->assignment_section_id)
            ->firstOrFail();

        $this->authorize('update', $section);
        $service->syncSectionSubjects($section, $this->assignment_rows);
        $this->dispatch('toast', type: 'success', message: 'Subject assignments saved.');
    }

    public function generateTimetable(AcademicService $service, SchoolSettingsService $settings): void
    {
        $this->authorize('create', AcademicYear::class);
        $school = $settings->currentSchool();
        abort_unless($school && $this->timetable_section_id, 404);

        $section = Section::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('id', $this->timetable_section_id)
            ->firstOrFail();

        try {
            $service->generateTimetable(
                $school,
                $section,
                $this->timetable_term_id ?: null,
                $this->timetable_session_id ?: null,
            );
            $this->dispatch('toast', type: 'success', message: 'Timetable generated.');
        } catch (\RuntimeException $e) {
            $this->addError('timetable', $e->getMessage());
        }
    }

    public function clearTimetable(AcademicService $service, SchoolSettingsService $settings): void
    {
        $this->authorize('create', AcademicYear::class);
        $school = $settings->currentSchool();
        abort_unless($school && $this->timetable_section_id, 404);

        $section = Section::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('id', $this->timetable_section_id)
            ->firstOrFail();

        $service->clearTimetable($section, $this->timetable_term_id ?: null);
        $this->dispatch('toast', type: 'success', message: 'Timetable cleared.');
    }

    protected function formRules(): array
    {
        return match ($this->tab) {
            'years' => [
                'form_name' => 'required|string|max:100',
                'form_start_date' => 'required|date',
                'form_end_date' => 'required|date|after_or_equal:form_start_date',
            ],
            'sessions' => [
                'form_name' => 'required|string|max:100',
                'form_start_time' => 'nullable|date_format:H:i',
                'form_end_time' => 'nullable|date_format:H:i',
            ],
            'terms' => [
                'form_name' => 'required|string|max:100',
                'form_academic_year_id' => 'required|exists:academic_years,id',
                'form_start_date' => 'required|date',
                'form_end_date' => 'required|date|after_or_equal:form_start_date',
            ],
            'departments' => [
                'form_name' => 'required|string|max:100',
                'form_code' => 'nullable|string|max:20',
            ],
            'subjects' => [
                'form_name' => 'required|string|max:100',
                'form_code' => 'nullable|string|max:20',
                'form_class_ids' => 'required|array|min:1',
                'form_class_ids.*' => 'integer|exists:classes,id',
            ],
            'classes' => [
                'form_name' => 'required|string|max:100',
                'form_capacity' => 'required|integer|min:1|max:500',
            ],
            'sections' => [
                'form_name' => 'required|string|max:100',
                'form_class_id' => 'required|exists:classes,id',
                'form_capacity' => 'required|integer|min:1|max:500',
            ],
            default => [],
        };
    }

    public function resetForm(): void
    {
        $this->showForm = false;
        $this->editingUuid = null;
        $this->form_name = '';
        $this->form_code = '';
        $this->form_description = '';
        $this->form_start_date = '';
        $this->form_end_date = '';
        $this->form_is_current = false;
        $this->form_is_active = true;
        $this->form_capacity = '40';
        $this->form_room = '';
        $this->form_academic_year_id = null;
        $this->form_class_id = null;
        $this->form_department_id = null;
        $this->form_class_ids = [];
        $this->form_class_teacher_id = null;
        $this->form_start_time = '';
        $this->form_end_time = '';
        $this->subject_teacher_rows = [];
        $this->resetValidation();
    }

    public function render(AcademicService $service, SchoolSettingsService $settings)
    {
        $school = $settings->currentSchool();
        $filters = [
            'search' => $this->search,
            'year_id' => $this->filterYear,
            'class_id' => $this->filterClass,
            'department_id' => $this->filterDepartment,
            'active' => $this->filterActive,
        ];

        $records = null;
        $timetable = collect();

        if ($school) {
            $records = match ($this->tab) {
                'years' => $service->paginateYears($school->id, $filters),
                'sessions' => $service->paginateSessions($school->id, $filters),
                'terms' => $service->paginateTerms($school->id, $filters),
                'departments' => $service->paginateDepartments($school->id, $filters),
                'subjects' => $service->paginateSubjects($school->id, $filters),
                'classes' => $service->paginateClasses($school->id, $filters),
                'sections' => $service->paginateSections($school->id, $filters),
                default => null,
            };

            if ($this->tab === 'timetable' && $this->timetable_section_id) {
                $timetable = $service->getTimetableForSection(
                    $this->timetable_section_id,
                    $this->timetable_term_id ?: null
                );
            }
        }

        $assignmentSubjects = collect();
        if ($school && $this->assignment_section_id) {
            $section = Section::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->where('id', $this->assignment_section_id)
                ->first();
            if ($section) {
                $assignmentSubjects = $service->subjectsForClass($school->id, $section->class_id);
            }
        }

        $subjectAssignmentSections = collect();
        if ($school && $this->tab === 'subjects' && $this->showForm && $this->form_class_ids !== []) {
            $subjectAssignmentSections = $service->sectionsForSubjectClasses(
                $school->id,
                array_map('intval', $this->form_class_ids)
            );
        }

        return view('livewire.admin.academic-management', [
            'records' => $records,
            'years' => $school ? $service->yearsForSchool($school->id) : collect(),
            'departments' => $school ? $service->departmentsForSchool($school->id) : collect(),
            'classes' => $school ? $service->classesForSchool($school->id) : collect(),
            'sections' => $school ? $service->sectionsForSchool($school->id) : collect(),
            'teachers' => $school ? $service->teachersForSchool($school->id) : collect(),
            'subjectAssignmentSections' => $subjectAssignmentSections,
            'sessions' => $school ? $service->paginateSessions($school->id, [], 100)->items() : [],
            'terms' => $school ? AcademicTerm::withoutGlobalScopes()->where('school_id', $school->id)->orderByDesc('start_date')->get() : collect(),
            'assignmentSubjects' => $assignmentSubjects,
            'timetable' => $timetable,
            'canManage' => auth()->user()?->can('academic.manage'),
        ]);
    }
}
