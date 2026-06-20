<?php

namespace App\Livewire\Public;

use App\Models\School;
use App\Models\Section;
use App\Rules\UniquePlatformUserEmail;
use App\Services\StudentRegistrationService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.guest')]
#[Title('Student Registration')]
class StudentRegistrationForm extends Component
{
    public School $school;

    public string $first_name = '';

    public string $last_name = '';

    public string $email = '';

    public string $phone = '';

    public ?string $date_of_birth = null;

    public string $gender = '';

    public string $address = '';

    public ?int $section_id = null;

    public bool $create_account = false;

    public string $password = '';

    public bool $submitted = false;

    public ?string $admission_number = null;

    public function mount(School $school): void
    {
        $this->school = $school;
        app()->instance('currentSchool', $school);
    }

    public function submit(StudentRegistrationService $service): void
    {
        $rules = [
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'date_of_birth' => 'nullable|date|before:today',
            'gender' => 'nullable|in:male,female,other',
            'section_id' => 'nullable|exists:sections,id',
        ];

        if ($this->create_account) {
            $rules['email'] = ['required', 'email', new UniquePlatformUserEmail];
            $rules['password'] = 'nullable|min:8';
        }

        $this->validate($rules);

        try {
            $student = $service->register($this->only([
                'first_name', 'last_name', 'email', 'phone', 'date_of_birth',
                'gender', 'address', 'section_id', 'create_account', 'password',
            ]), $this->school->id);

            $this->admission_number = $student->admission_number;
            $this->submitted = true;
        } catch (\RuntimeException $e) {
            $this->addError('form', $e->getMessage());
        }
    }

    public function render()
    {
        $sections = Section::withoutGlobalScopes()
            ->where('school_id', $this->school->id)
            ->with('schoolClass')
            ->orderBy('name')
            ->get();

        return view('livewire.public.student-registration-form', compact('sections'));
    }
}
