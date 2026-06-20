<?php

namespace App\Livewire\Public;

use App\Models\Admission;
use App\Models\School;
use App\Services\AdmissionService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.portal')]
#[Title('Track Application')]
class AdmissionTrack extends Component
{
    public School $school;

    public string $application_number = '';

    public string $email = '';

    public ?Admission $admission = null;

    public bool $searched = false;

    public function mount(School $school): void
    {
        $this->school = $school;
        app()->instance('currentSchool', $school);
    }

    public function track(AdmissionService $service): void
    {
        $this->validate([
            'application_number' => 'required|string|max:50',
            'email' => 'required|email',
        ]);

        $this->admission = $service->findForTracking(
            $this->application_number,
            $this->email,
            $this->school->id
        );

        $this->searched = true;
    }

    public function render()
    {
        return view('livewire.public.admission-track');
    }
}
