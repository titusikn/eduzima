<?php

namespace App\Livewire\Admin;

use App\Enums\ParentRelation;
use App\Enums\UserStatus;
use App\Models\ParentModel;
use App\Models\School;
use App\Models\Student;
use App\Rules\UniquePlatformUserEmail;
use App\Services\ParentManagementService;
use App\Services\SchoolSettingsService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Manage Parent')]
class ParentForm extends Component
{
    public ?ParentModel $parent = null;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $password = '';

    public string $status = 'active';

    public string $occupation = '';

    public string $relation = 'guardian';

    public bool $send_verification = true;

    /** @var list<int> */
    public array $student_ids = [];

    public string $studentSearch = '';

    public function mount(?ParentModel $parent = null, SchoolSettingsService $settings): void
    {
        $school = $settings->currentSchool()
            ?? (auth()->user()?->school_id
                ? School::query()->find(auth()->user()->school_id)
                : null);

        if ($school) {
            app()->instance('currentSchool', $school);
        } elseif (auth()->user()?->isSuperAdmin()) {
            session()->flash('status', 'Select a school in School Settings before managing parents.');
            $this->redirect(route('admin.school-settings'), navigate: false);

            return;
        } else {
            abort(403, 'Your account is not linked to a school.');
        }

        if ($parent?->exists) {
            abort_unless($parent->school_id === $school->id, 404);
            $this->authorize('update', $parent);
            $this->parent = $parent->load(['user', 'students']);
            $user = $this->parent->user;
            abort_unless($user, 404, 'Parent login account not found.');

            $this->name = $user->name;
            $this->email = $user->email;
            $this->phone = $user->phone ?? '';
            $this->status = $user->status->value;
            $this->occupation = $parent->occupation ?? '';
            $this->relation = $parent->relation ?? ParentRelation::Guardian->value;
            $this->student_ids = $parent->students->pluck('id')->all();
        } else {
            $this->parent = null;
            $this->authorize('create', ParentModel::class);
        }
    }

    public function save(ParentManagementService $service, SchoolSettingsService $settings): void
    {
        $school = $settings->currentSchool()
            ?? (auth()->user()?->school_id
                ? School::query()->find(auth()->user()->school_id)
                : null);

        abort_unless($school, 403, 'Your account is not linked to a school.');

        $rules = [
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', new UniquePlatformUserEmail($this->parent?->user_id)],
            'phone' => 'nullable|string|max:20',
            'status' => 'required|in:active,inactive,suspended',
            'occupation' => 'nullable|string|max:120',
            'relation' => ['required', Rule::enum(ParentRelation::class)],
            'student_ids' => 'array',
            'student_ids.*' => [
                'integer',
                Rule::exists('students', 'id')->where(fn ($q) => $q->where('school_id', $school->id)),
            ],
        ];

        if (! $this->parent?->exists) {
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
            'occupation' => $this->occupation ?: null,
            'relation' => $this->relation,
            'send_verification' => $this->send_verification,
            'student_ids' => $this->student_ids,
        ];

        if ($this->parent?->exists) {
            $service->update($this->parent, $payload, auth()->user());
            $this->dispatch('toast', type: 'success', message: 'Parent updated successfully.');
            $this->redirect(route('admin.parents.show', $this->parent), navigate: true);

            return;
        }

        $parent = $service->create($school, $payload, auth()->user());
        $this->dispatch('toast', type: 'success', message: 'Parent account created.');
        $this->redirect(route('admin.parents.show', $parent), navigate: true);
    }

    public function render(SchoolSettingsService $settings): mixed
    {
        $school = $settings->currentSchool();

        $allStudents = $school
            ? Student::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->with('section.schoolClass')
                ->orderBy('first_name')
                ->orderBy('last_name')
                ->get()
            : collect();

        $students = $this->filterStudentsForLinking($allStudents);

        return view('livewire.admin.parent-form', [
            'parent' => $this->parent,
            'relations' => ParentRelation::cases(),
            'students' => $students,
            'totalStudents' => $allStudents->count(),
            'selectedCount' => count($this->student_ids),
        ]);
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Student>  $students
     * @return \Illuminate\Support\Collection<int, Student>
     */
    protected function filterStudentsForLinking($students)
    {
        $term = mb_strtolower(trim($this->studentSearch));

        if ($term === '') {
            return $students;
        }

        return $students->filter(function (Student $student) use ($term) {
            if (in_array($student->id, $this->student_ids, true)) {
                return true;
            }

            $haystack = mb_strtolower(implode(' ', array_filter([
                $student->fullName(),
                $student->first_name,
                $student->other_name,
                $student->last_name,
                $student->admission_number,
                $student->roll_number,
                $student->section?->schoolClass?->name,
                $student->section?->name,
            ])));

            return str_contains($haystack, $term);
        })->values();
    }
}
