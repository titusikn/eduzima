<?php

namespace App\Livewire\Public;

use App\Models\School;
use App\Services\AdmissionPortalService;
use App\Services\AdmissionService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.portal')]
#[Title('Online Admission')]
class AdmissionPortal extends Component
{
    use WithFileUploads;

    public School $school;

    public int $step = 1;

    public const STEPS = 5;

    public ?int $class_id = null;

    public string $first_name = '';

    public string $other_name = '';

    public string $last_name = '';

    public string $email = '';

    public string $phone = '';

    public ?string $date_of_birth = null;

    public string $gender = '';

    public string $address = '';

    public string $parent_name = '';

    public string $parent_phone = '';

    public string $parent_email = '';

    public string $previous_school = '';

    public string $notes = '';

    public $birth_certificate;

    public $report_card;

    public $passport_photo;

    public bool $submitted = false;

    public ?string $application_number = null;

    public function mount(School $school, AdmissionPortalService $portal): void
    {
        $this->school = $school;
        app()->instance('currentSchool', $school);
    }

    public function nextStep(): void
    {
        $this->validate($this->rulesForStep($this->step));
        $this->step = min($this->step + 1, self::STEPS);
    }

    public function previousStep(): void
    {
        $this->step = max($this->step - 1, 1);
    }

    public function submit(AdmissionService $service, AdmissionPortalService $portal): void
    {
        $this->validate(array_merge(
            $this->rulesForStep(1),
            $this->rulesForStep(2),
            $this->rulesForStep(3),
            $this->rulesForStep(4),
        ));

        $documents = [];
        if ($this->birth_certificate) {
            $documents[] = ['file' => $this->birth_certificate, 'title' => 'Birth Certificate', 'type' => 'birth_certificate'];
        }
        if ($this->report_card) {
            $documents[] = ['file' => $this->report_card, 'title' => 'Report Card', 'type' => 'report_card'];
        }
        if ($this->passport_photo) {
            $documents[] = ['file' => $this->passport_photo, 'title' => 'Passport Photo', 'type' => 'passport_photo'];
        }

        try {
            $admission = $service->submitApplication($this->only([
                'class_id', 'first_name', 'other_name', 'last_name', 'email', 'phone',
                'date_of_birth', 'gender', 'address', 'parent_name', 'parent_phone',
                'parent_email', 'previous_school', 'notes',
            ]), $this->school->id, $documents);

            $this->application_number = $admission->application_number;
            $this->submitted = true;
        } catch (\RuntimeException $e) {
            $this->addError('form', $e->getMessage());
            $this->step = 1;
        }
    }

    protected function rulesForStep(int $step): array
    {
        return match ($step) {
            1 => [
                'class_id' => 'required|exists:classes,id',
            ],
            2 => [
                'first_name' => 'required|string|max:100',
                'last_name' => 'required|string|max:100',
                'other_name' => 'nullable|string|max:100',
                'email' => 'required|email|max:255',
                'phone' => 'nullable|string|max:20',
                'date_of_birth' => 'nullable|date|before:today',
                'gender' => 'nullable|in:male,female,other',
                'address' => 'nullable|string|max:500',
            ],
            3 => [
                'parent_name' => 'nullable|string|max:100',
                'parent_phone' => 'nullable|string|max:20',
                'parent_email' => 'nullable|email|max:255',
                'previous_school' => 'nullable|string|max:200',
                'notes' => 'nullable|string|max:1000',
            ],
            4 => [
                'birth_certificate' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
                'report_card' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
                'passport_photo' => 'nullable|image|max:2048',
            ],
            default => [],
        };
    }

    public function render(AdmissionPortalService $portal)
    {
        $settings = $portal->settingsFor($this->school);
        $classes = $portal->openClasses($this->school);

        return view('livewire.public.admission-portal', [
            'settings' => $settings,
            'classes' => $classes,
            'stepLabels' => ['Class', 'Applicant', 'Guardian', 'Documents', 'Review'],
        ]);
    }
}
