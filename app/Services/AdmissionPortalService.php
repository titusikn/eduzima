<?php

namespace App\Services;

use App\Models\AdmissionClassConfig;
use App\Models\AdmissionSetting;
use App\Models\School;
use App\Models\SchoolClass;
use Illuminate\Support\Collection;

class AdmissionPortalService
{
    public function __construct(
        protected SchoolSettingsService $schoolSettings,
    ) {}

    public function isPortalAccessible(?School $school = null): bool
    {
        $school = $school ?? $this->schoolSettings->currentSchool();

        if (! $school || ! $this->schoolSettings->isAdmissionOpen($school)) {
            return false;
        }

        $settings = $this->settingsFor($school);

        if ($settings?->application_deadline && now()->isAfter($settings->application_deadline)) {
            return false;
        }

        return true;
    }

    public function portalClosedReason(?School $school = null): ?string
    {
        $school = $school ?? $this->schoolSettings->currentSchool();

        if (! $school) {
            return 'School not found.';
        }

        if (! $school->admission_enabled) {
            return 'The admission portal is currently closed. Please check back later.';
        }

        $settings = $this->settingsFor($school);

        if ($settings?->application_deadline && now()->isAfter($settings->application_deadline)) {
            return 'The application deadline has passed ('.$settings->application_deadline->format('M d, Y H:i').').';
        }

        return null;
    }

    public function settingsFor(School $school): AdmissionSetting
    {
        return AdmissionSetting::withoutGlobalScopes()->firstOrCreate(
            ['school_id' => $school->id],
            [
                'portal_intro' => 'Welcome to our online admission portal. Complete all steps to submit your application.',
                'instructions' => 'Ensure all documents are clear and legible. You will receive a confirmation email after submission.',
            ]
        );
    }

    public function openClasses(School $school): Collection
    {
        $classes = SchoolClass::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->orderBy('name')
            ->get();

        return $classes->filter(function (SchoolClass $class) use ($school) {
            $config = $this->classConfig($school, $class->id);

            if (! $config->is_open) {
                return false;
            }

            if ($config->deadline && now()->isAfter($config->deadline)) {
                return false;
            }

            return ! $config->isFull();
        })->values();
    }

    public function classConfig(School $school, int $classId): AdmissionClassConfig
    {
        return AdmissionClassConfig::withoutGlobalScopes()->firstOrCreate(
            ['school_id' => $school->id, 'class_id' => $classId],
            ['quota' => 0, 'is_open' => true]
        );
    }

    public function canApplyToClass(School $school, int $classId): array
    {
        if (! $this->isPortalAccessible($school)) {
            return ['allowed' => false, 'message' => $this->portalClosedReason($school)];
        }

        $config = $this->classConfig($school, $classId);

        if (! $config->is_open) {
            return ['allowed' => false, 'message' => 'Applications for this class are not open.'];
        }

        if ($config->deadline && now()->isAfter($config->deadline)) {
            return ['allowed' => false, 'message' => 'The deadline for this class has passed.'];
        }

        if ($config->isFull()) {
            return ['allowed' => false, 'message' => 'Admission quota for this class is full.'];
        }

        return ['allowed' => true, 'message' => null, 'config' => $config];
    }
}
