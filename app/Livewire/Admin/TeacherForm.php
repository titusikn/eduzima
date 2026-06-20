<?php



namespace App\Livewire\Admin;



use App\Enums\UserStatus;

use App\Models\School;

use App\Models\Section;

use App\Models\Subject;

use App\Models\Teacher;

use App\Rules\UniquePlatformUserEmail;

use App\Services\SchoolSettingsService;

use App\Services\TeacherAssignmentService;

use App\Services\TeacherService;

use Livewire\Attributes\Layout;

use Livewire\Attributes\Title;

use Livewire\Component;



#[Layout('layouts.app')]

#[Title('Manage Teacher')]

class TeacherForm extends Component

{

    public ?Teacher $teacher = null;



    public string $name = '';



    public string $email = '';



    public string $phone = '';



    public string $password = '';



    public string $status = 'active';



    public string $employee_id = '';



    public string $qualification = '';



    public ?string $joining_date = null;



    public ?string $salary = null;



    public bool $send_verification = true;



    /** @var array<int, array{section_id: string, subject_id: string}> */

    public array $subject_assignment_rows = [];



    /** @var list<int|string> */

    public array $class_teacher_section_ids = [];



    public function mount(?Teacher $teacher = null, SchoolSettingsService $settings): void

    {

        $school = $settings->currentSchool()
            ?? (auth()->user()?->school_id
                ? School::query()->find(auth()->user()->school_id)
                : null);

        if ($school) {

            app()->instance('currentSchool', $school);

        } elseif (auth()->user()?->isSuperAdmin()) {

            session()->flash('status', 'Select a school in School Settings before managing teachers.');

            $this->redirect(route('admin.school-settings'), navigate: false);

            return;

        } else {

            abort(403, 'Your account is not linked to a school. Contact an administrator.');

        }



        if ($teacher?->exists) {

            abort_unless($teacher->school_id === $school->id, 404);

            $this->authorize('update', $teacher);

            $this->teacher = $teacher->load('user');

            $user = $this->teacher->user;

            $this->name = $user->name;

            $this->email = $user->email;

            $this->phone = $user->phone ?? '';

            $this->status = $user->status->value;

            $this->employee_id = $teacher->employee_id ?? '';

            $this->qualification = $teacher->qualification ?? '';

            $this->joining_date = $teacher->joining_date?->format('Y-m-d');

            $this->salary = $teacher->salary !== null ? (string) $teacher->salary : null;



            $this->loadAssignments(app(TeacherAssignmentService::class));

        } else {

            $this->teacher = null;

            $this->authorize('create', Teacher::class);

            $this->subject_assignment_rows = [['section_id' => '', 'subject_id' => '']];

        }

    }



    protected function loadAssignments(TeacherAssignmentService $assignments): void

    {

        if (! $this->teacher?->exists) {

            return;

        }



        $rows = $assignments->subjectAssignments($this->teacher)

            ->map(fn ($row) => [

                'section_id' => (string) $row->section_id,

                'subject_id' => (string) $row->subject_id,

            ])

            ->all();



        $this->subject_assignment_rows = $rows !== [] ? $rows : [['section_id' => '', 'subject_id' => '']];



        $this->class_teacher_section_ids = $assignments->classTeacherSections($this->teacher)

            ->pluck('id')

            ->map(fn ($id) => (string) $id)

            ->all();

    }



    public function addSubjectRow(): void

    {

        $this->subject_assignment_rows[] = ['section_id' => '', 'subject_id' => ''];

    }



    public function removeSubjectRow(int $index): void

    {

        unset($this->subject_assignment_rows[$index]);

        $this->subject_assignment_rows = array_values($this->subject_assignment_rows)

            ?: [['section_id' => '', 'subject_id' => '']];

    }



    public function save(TeacherService $service, SchoolSettingsService $settings): void

    {

        $school = $settings->currentSchool()
            ?? (auth()->user()?->school_id
                ? School::query()->find(auth()->user()->school_id)
                : null);

        abort_unless($school, 403, 'Your account is not linked to a school.');



        $rules = [

            'name' => 'required|string|max:255',

            'email' => ['required', 'email', 'max:255', new UniquePlatformUserEmail($this->teacher?->user_id)],

            'phone' => 'nullable|string|max:20',

            'status' => 'required|in:active,inactive,suspended',

            'employee_id' => 'nullable|string|max:50',

            'qualification' => 'nullable|string|max:255',

            'joining_date' => 'nullable|date',

            'salary' => 'nullable|numeric|min:0',

            'subject_assignment_rows' => 'array',

            'subject_assignment_rows.*.section_id' => 'nullable|exists:sections,id',

            'subject_assignment_rows.*.subject_id' => 'nullable|exists:subjects,id',

            'class_teacher_section_ids' => 'array',

            'class_teacher_section_ids.*' => 'exists:sections,id',

        ];



        if (! $this->teacher?->exists) {

            $rules['password'] = 'required|min:8';

        } else {

            $rules['password'] = 'nullable|min:8';

        }



        $this->validate($rules);



        $payload = [

            'name' => $this->name,

            'email' => $this->email,

            'phone' => $this->phone,

            'password' => $this->password,

            'status' => UserStatus::from($this->status),

            'employee_id' => $this->employee_id ?: null,

            'qualification' => $this->qualification ?: null,

            'joining_date' => $this->joining_date,

            'salary' => $this->salary !== null && $this->salary !== '' ? $this->salary : null,

            'send_verification' => $this->send_verification,

        ];



        if ($this->teacher?->exists) {

            $teacher = $service->update($this->teacher, $payload, auth()->user());

            $service->syncAssignments(

                $teacher,

                $this->subject_assignment_rows,

                array_map('intval', $this->class_teacher_section_ids),

            );

            session()->flash('status', 'Teacher and assignments updated successfully.');

            $this->redirect(route('admin.teachers.edit', $teacher), navigate: false);

        } else {

            $teacher = $service->create($school, $payload, auth()->user());

            session()->flash('status', 'Teacher created. Assign subjects and class arms below.');

            $this->redirect(route('admin.teachers.edit', $teacher), navigate: false);

        }

    }



    public function render(

        TeacherAssignmentService $assignments,

        SchoolSettingsService $settings,

    ): mixed {

        $school = $settings->currentSchool();

        $sections = $school

            ? Section::withoutGlobalScopes()

                ->where('school_id', $school->id)

                ->with('schoolClass')

                ->orderBy('name')

                ->get()

            : collect();



        $subjects = $school

            ? Subject::withoutGlobalScopes()

                ->where('school_id', $school->id)

                ->where('is_active', true)

                ->with('schoolClasses')

                ->orderBy('name')

                ->get()

            : collect();



        $subjectsByRow = [];

        foreach ($this->subject_assignment_rows as $index => $row) {

            $sectionId = (int) ($row['section_id'] ?? 0);

            $subjectsByRow[$index] = $assignments->subjectsForSectionArm($school?->id ?? 0, $sectionId ?: null);

        }



        return view('livewire.admin.teacher-form', [

            'sections' => $sections,

            'subjects' => $subjects,

            'subjectsByRow' => $subjectsByRow,

        ]);

    }

}

