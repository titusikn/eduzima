<?php

namespace App\Livewire\Admin;

use App\Models\Student;
use App\Models\User;
use App\Repositories\Contracts\StudentRepositoryInterface;
use App\Services\AcademicService;
use App\Services\SchoolSettingsService;
use App\Services\StudentService;
use App\Support\NigeriaLocations;
use App\Support\StudentFormCatalog;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
class StudentForm extends Component
{
    use WithFileUploads;

    public ?Student $student = null;

    public string $first_name = '';

    public string $other_name = '';

    public string $last_name = '';

    public string $email = '';

    public string $phone = '';

    public string $account_password = '';

    public string $date_of_birth = '';

    public string $gender = '';

    public string $country = 'Nigeria';

    public string $state_of_origin = '';

    public string $lga_of_origin = '';

    public string $current_address = '';

    public string $home_address = '';

    public string $religion = '';

    public string $blood_group = '';

    public string $previous_school = '';

    public ?int $section_id = null;

    public string $roll_number = '';

    public string $admission_date = '';

    public $passportUpload;

    public ?string $passportUploadSuccess = null;

    public bool $passportPhotoValid = false;

    public array $emergency_contacts = [];

    public ?int $parent_user_id = null;

    public function mount(?Student $student = null): void
    {
        if ($school = app(SchoolSettingsService::class)->currentSchool()) {
            app()->instance('currentSchool', $school);
        }

        if ($student?->exists) {
            $this->authorize('update', $student);
            $this->student = $student->load(['emergencyContacts', 'parent']);
            $this->fillFromStudent();
        } else {
            $this->authorize('create', Student::class);
            $this->emergency_contacts = [['name' => '', 'phone' => '', 'relationship' => '', 'email' => '', 'is_primary' => true]];
            $this->admission_date = now()->format('d/m/Y');
        }
    }

    public function updatedCountry(): void
    {
        if (! NigeriaLocations::isNigeria($this->country)) {
            $this->state_of_origin = '';
            $this->lga_of_origin = '';
        }
    }

    public function updatedStateOfOrigin(): void
    {
        $this->lga_of_origin = '';
    }

    public function updatedPassportUpload(): void
    {
        $this->resetErrorBag('passportUpload');
        $this->passportUploadSuccess = null;
        $this->passportPhotoValid = false;

        if (! $this->passportUpload) {
            return;
        }

        $validator = validator(
            ['passportUpload' => $this->passportUpload],
            ['passportUpload' => ['required', 'image', 'max:2048']],
            $this->passportUploadMessages(),
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->get('passportUpload') as $message) {
                $this->addError('passportUpload', $message);
            }

            return;
        }

        $this->passportPhotoValid = true;
        $sizeKb = number_format($this->passportUpload->getSize() / 1024, 0);
        $this->passportUploadSuccess = "Photo accepted ({$sizeKb} KB). It will be saved when you submit the form.";

        $this->dispatch('toast', type: 'success', message: 'Passport photo is valid and ready to save.');
    }

    protected function passportUploadMessages(): array
    {
        return [
            'passportUpload.max' => 'Passport photo must not exceed 2MB.',
            'passportUpload.image' => 'Passport photo must be an image file (JPG, PNG, or WebP).',
            'passportUpload.required' => 'Please choose a passport photo file.',
        ];
    }

    protected function fillFromStudent(): void
    {
        $s = $this->student;
        $this->first_name = $s->first_name;
        $this->other_name = $s->other_name ?? '';
        $this->last_name = $s->last_name;
        $this->email = $s->email ?? '';
        $this->phone = $s->phone ?? '';
        $this->date_of_birth = $this->formatDateForDisplay($s->date_of_birth);
        $this->gender = $s->gender ?? '';
        $this->country = $s->country ?? $s->nationality ?? 'Nigeria';
        $this->state_of_origin = $s->state_of_origin ?? '';
        $this->lga_of_origin = $s->lga_of_origin ?? '';
        $this->current_address = $s->current_address ?? $s->address ?? '';
        $this->home_address = $s->home_address ?? '';
        $this->religion = $s->religion ?? '';
        $this->blood_group = $s->blood_group ?? '';
        $this->previous_school = $s->previous_school ?? '';
        $this->section_id = $s->section_id;
        $this->roll_number = $s->roll_number ?? '';
        $this->admission_date = $this->formatDateForDisplay($s->admission_date);
        $this->parent_user_id = $s->parent?->user_id;
        $this->emergency_contacts = $s->emergencyContacts->map(fn ($c) => [
            'name' => $c->name,
            'phone' => $c->phone,
            'relationship' => $c->relationship ?? '',
            'email' => $c->email ?? '',
            'is_primary' => $c->is_primary,
        ])->toArray() ?: [['name' => '', 'phone' => '', 'relationship' => '', 'email' => '', 'is_primary' => true]];
    }

    protected function formatDateForDisplay($date): string
    {
        if (! $date) {
            return '';
        }

        return Carbon::parse($date)->format('d/m/Y');
    }

    protected function parseDisplayDate(?string $value): ?string
    {
        if (! $value || trim($value) === '') {
            return null;
        }

        return Carbon::createFromFormat('d/m/Y', trim($value))->format('Y-m-d');
    }

    public function addEmergencyContact(): void
    {
        $this->emergency_contacts[] = ['name' => '', 'phone' => '', 'relationship' => '', 'email' => '', 'is_primary' => false];
    }

    public function removeEmergencyContact(int $index): void
    {
        unset($this->emergency_contacts[$index]);
        $this->emergency_contacts = array_values($this->emergency_contacts);
    }

    public function save(StudentService $service, SchoolSettingsService $settings): void
    {
        $school = $settings->currentSchool();
        abort_unless($school, 403);

        app()->instance('currentSchool', $school);

        $rules = [
            'first_name' => 'required|string|max:100',
            'other_name' => 'nullable|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:30',
            'date_of_birth' => ['nullable', 'regex:/^\d{2}\/\d{2}\/\d{4}$/'],
            'admission_date' => ['nullable', 'regex:/^\d{2}\/\d{2}\/\d{4}$/'],
            'gender' => 'nullable|in:male,female,other',
            'country' => 'required|string|max:100',
            'religion' => 'nullable|string|max:100',
            'blood_group' => 'nullable|string|max:10',
            'section_id' => 'nullable|exists:sections,id',
            'passportUpload' => 'nullable|image|max:2048',
            'state_of_origin' => 'nullable|string|max:100',
            'lga_of_origin' => 'nullable|string|max:100',
            'current_address' => 'nullable|string|max:1000',
            'home_address' => 'nullable|string|max:1000',
            'account_password' => 'nullable|string|min:8',
        ];

        if (NigeriaLocations::isNigeria($this->country)) {
            $rules['state_of_origin'] = 'required|string|max:100';
            $rules['lga_of_origin'] = 'required|string|max:100';
        }

        $this->validate($rules, array_merge($this->passportUploadMessages(), [
            'date_of_birth.regex' => 'Date of birth must be in dd/mm/yyyy format.',
            'admission_date.regex' => 'Admission date must be in dd/mm/yyyy format.',
            'state_of_origin.required' => 'State of origin is required when country is Nigeria.',
            'lga_of_origin.required' => 'LGA of origin is required when country is Nigeria.',
        ]));

        $dateOfBirth = null;
        $admissionDate = null;

        if ($this->date_of_birth) {
            try {
                $dateOfBirth = $this->parseDisplayDate($this->date_of_birth);
            } catch (\Exception) {
                $this->addError('date_of_birth', 'Invalid date of birth. Use a valid dd/mm/yyyy date.');

                return;
            }
        }

        if ($this->admission_date) {
            try {
                $admissionDate = $this->parseDisplayDate($this->admission_date);
            } catch (\Exception) {
                $this->addError('admission_date', 'Invalid admission date. Use a valid dd/mm/yyyy date.');

                return;
            }
        }

        $payload = [
            'first_name' => $this->first_name,
            'other_name' => $this->other_name ?: null,
            'last_name' => $this->last_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'date_of_birth' => $dateOfBirth,
            'gender' => $this->gender ?: null,
            'country' => $this->country,
            'nationality' => $this->country,
            'state_of_origin' => NigeriaLocations::isNigeria($this->country) ? $this->state_of_origin : null,
            'lga_of_origin' => NigeriaLocations::isNigeria($this->country) ? $this->lga_of_origin : null,
            'current_address' => $this->current_address,
            'home_address' => $this->home_address,
            'address' => $this->current_address,
            'religion' => $this->religion ?: null,
            'blood_group' => $this->blood_group ?: null,
            'previous_school' => $this->previous_school,
            'section_id' => $this->section_id,
            'roll_number' => $this->roll_number,
            'admission_date' => $admissionDate,
            'emergency_contacts' => $this->emergency_contacts,
            'account_password' => $this->account_password ?: null,
        ];

        if ($this->student) {
            $student = $service->update($this->student, $payload, $this->passportUpload);
        } else {
            $student = $service->create($payload, $school, $this->passportUpload);
        }

        if ($this->parent_user_id) {
            $service->linkParent($student, $this->parent_user_id);
        }

        $this->dispatch('toast', type: 'success', message: 'Student saved.');
        $this->redirect(route('admin.students.show', $student), navigate: true);
    }

    public function title(): string
    {
        return $this->student ? 'Edit Student' : 'Add Student';
    }

    public function render(
        StudentRepositoryInterface $repo,
        SchoolSettingsService $settings,
        AcademicService $academic,
    ) {
        $school = $this->student?->school ?? $settings->currentSchool();

        if ($school) {
            $academic->ensureDefaultSectionsForSchool($school);
        }

        $schoolId = $school?->id;

        return view('livewire.admin.student-form', [
            'sections' => $schoolId ? $repo->sectionsForSchool($schoolId) : collect(),
            'classes' => $schoolId
                ? \App\Models\SchoolClass::withoutGlobalScopes()
                    ->where('school_id', $schoolId)
                    ->with(['sections' => fn ($query) => $query->orderBy('name')])
                    ->orderBy('name')
                    ->get()
                : collect(),
            'parentUsers' => $schoolId
                ? User::where('school_id', $schoolId)->role('parent')->orderBy('name')->get()
                : collect(),
            'bloodGroups' => StudentFormCatalog::bloodGroups(),
            'religions' => StudentFormCatalog::religions(),
            'countries' => StudentFormCatalog::countries(),
            'nigerianStates' => NigeriaLocations::states(),
            'nigerianLgas' => NigeriaLocations::lgas($this->state_of_origin),
            'isNigeria' => NigeriaLocations::isNigeria($this->country),
        ])->title($this->title());
    }
}
