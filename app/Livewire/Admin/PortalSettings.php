<?php

namespace App\Livewire\Admin;

use App\Models\School;
use App\Services\SchoolSettingsService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Portal Settings')]
class PortalSettings extends Component
{
    public bool $admissionEnabled = false;

    public bool $registrationEnabled = false;

    public function mount(SchoolSettingsService $settings): void
    {
        $school = $settings->currentSchool();

        if ($school) {
            $this->admissionEnabled = $school->admission_enabled;
            $this->registrationEnabled = $school->registration_enabled;
        }
    }

    public function toggleAdmission(SchoolSettingsService $settings): void
    {
        $this->authorizeSchool($settings);
        $school = $settings->currentSchool();
        $this->admissionEnabled = ! $this->admissionEnabled;
        $settings->toggleAdmission($school, $this->admissionEnabled);
        $this->dispatch('toast', type: 'success', message: $this->admissionEnabled ? 'Admission opened.' : 'Admission closed.');
    }

    public function toggleRegistration(SchoolSettingsService $settings): void
    {
        $this->authorizeSchool($settings);
        $school = $settings->currentSchool();
        $this->registrationEnabled = ! $this->registrationEnabled;
        $settings->toggleRegistration($school, $this->registrationEnabled);
        $this->dispatch('toast', type: 'success', message: $this->registrationEnabled ? 'Registration opened.' : 'Registration closed.');
    }

    protected function authorizeSchool(SchoolSettingsService $settings): void
    {
        $school = $settings->currentSchool();
        abort_unless($school && auth()->user()->can('manageSettings', $school), 403);
    }

    public function render()
    {
        return view('livewire.admin.portal-settings');
    }
}
