<?php

namespace App\Livewire\Admin;

use App\Models\AdmissionClassConfig;
use App\Models\SchoolClass;
use App\Services\AdmissionPortalService;
use App\Services\SchoolSettingsService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Admission Settings')]
class AdmissionConfiguration extends Component
{
    public ?string $application_deadline = null;

    public string $portal_intro = '';

    public string $instructions = '';

    public bool $entrance_exam_enabled = false;

    /** @var array<int, array<string, mixed>> */
    public array $classConfigs = [];

    public function mount(AdmissionPortalService $portal, SchoolSettingsService $settings): void
    {
        $school = $settings->currentSchool();
        abort_unless($school, 404);

        $admissionSettings = $portal->settingsFor($school);
        $this->application_deadline = $admissionSettings->application_deadline?->format('Y-m-d\TH:i');
        $this->portal_intro = $admissionSettings->portal_intro ?? '';
        $this->instructions = $admissionSettings->instructions ?? '';
        $this->entrance_exam_enabled = $admissionSettings->entrance_exam_enabled;

        $classes = SchoolClass::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->orderBy('name')
            ->get();

        foreach ($classes as $class) {
            $config = $portal->classConfig($school, $class->id);
            $this->classConfigs[$class->id] = [
                'class_name' => $class->name,
                'quota' => $config->quota,
                'is_open' => $config->is_open,
                'deadline' => $config->deadline?->format('Y-m-d\TH:i'),
                'entrance_exam_required' => $config->entrance_exam_required,
                'entrance_exam_at' => $config->entrance_exam_at?->format('Y-m-d\TH:i'),
                'entrance_exam_location' => $config->entrance_exam_location ?? '',
            ];
        }
    }

    public function save(AdmissionPortalService $portal, SchoolSettingsService $settings): void
    {
        $school = $settings->currentSchool();
        abort_unless($school && auth()->user()->can('manageSettings', $school), 403);

        $this->validate([
            'application_deadline' => 'nullable|date',
            'portal_intro' => 'nullable|string|max:2000',
            'instructions' => 'nullable|string|max:2000',
        ]);

        $admissionSettings = $portal->settingsFor($school);
        $admissionSettings->update([
            'application_deadline' => $this->application_deadline ?: null,
            'portal_intro' => $this->portal_intro,
            'instructions' => $this->instructions,
            'entrance_exam_enabled' => $this->entrance_exam_enabled,
        ]);

        foreach ($this->classConfigs as $classId => $data) {
            AdmissionClassConfig::withoutGlobalScopes()->updateOrCreate(
                ['school_id' => $school->id, 'class_id' => $classId],
                [
                    'quota' => (int) ($data['quota'] ?? 0),
                    'is_open' => (bool) ($data['is_open'] ?? true),
                    'deadline' => ! empty($data['deadline']) ? $data['deadline'] : null,
                    'entrance_exam_required' => (bool) ($data['entrance_exam_required'] ?? false),
                    'entrance_exam_at' => ! empty($data['entrance_exam_at']) ? $data['entrance_exam_at'] : null,
                    'entrance_exam_location' => $data['entrance_exam_location'] ?? null,
                ]
            );
        }

        $this->dispatch('toast', type: 'success', message: 'Admission settings saved.');
    }

    public function render()
    {
        return view('livewire.admin.admission-configuration');
    }
}
