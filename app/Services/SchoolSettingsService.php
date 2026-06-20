<?php

namespace App\Services;

use App\Models\School;
use App\Support\SchoolContext;
use Illuminate\Support\Facades\DB;

class SchoolSettingsService
{
    public function isAdmissionOpen(?School $school = null): bool
    {
        $school = $school ?? $this->currentSchool();

        return $school?->admission_enabled ?? false;
    }

    public function isRegistrationOpen(?School $school = null): bool
    {
        $school = $school ?? $this->currentSchool();

        return $school?->registration_enabled ?? false;
    }

    public function toggleAdmission(School $school, bool $enabled): School
    {
        return DB::transaction(function () use ($school, $enabled) {
            $school->update(['admission_enabled' => $enabled]);

            activity()
                ->performedOn($school)
                ->withProperties(['admission_enabled' => $enabled])
                ->log($enabled ? 'Admission opened' : 'Admission closed');

            return $school->fresh();
        });
    }

    public function toggleRegistration(School $school, bool $enabled): School
    {
        return DB::transaction(function () use ($school, $enabled) {
            $school->update(['registration_enabled' => $enabled]);

            activity()
                ->performedOn($school)
                ->withProperties(['registration_enabled' => $enabled])
                ->log($enabled ? 'Student registration opened' : 'Student registration closed');

            return $school->fresh();
        });
    }

    public function currentSchool(): ?School
    {
        if (app()->bound('currentSchool')) {
            return app('currentSchool');
        }

        return SchoolContext::resolveForUser();
    }
}
