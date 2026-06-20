<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\AcademicTerm;
use App\Models\School;
use App\Services\SchoolConfigurationService;
use Illuminate\Database\Seeder;

class SchoolSettingsSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::where('slug', 'demo-academy')->first();

        if (! $school) {
            return;
        }

        $config = app(SchoolConfigurationService::class);

        $config->updateGrading($school, $config->defaultGrading());
        $config->updateSms($school, $config->defaultSms());
        $config->updateEmail($school, array_merge($config->defaultEmail(), [
            'from_name' => $school->name,
            'from_address' => $school->email,
        ]));
        $config->updateCurrency($school, $config->defaultCurrency());
        $config->updateLanding($school, $config->defaultLanding($school));

        $year = $school->academicYears()->withoutGlobalScopes()->first();

        AcademicSession::withoutGlobalScopes()->firstOrCreate(
            ['school_id' => $school->id, 'name' => 'Morning Session'],
            ['start_time' => '08:00', 'end_time' => '12:00', 'is_active' => true]
        );

        AcademicSession::withoutGlobalScopes()->firstOrCreate(
            ['school_id' => $school->id, 'name' => 'Afternoon Session'],
            ['start_time' => '13:00', 'end_time' => '17:00', 'is_active' => true]
        );

        if ($year) {
            AcademicTerm::withoutGlobalScopes()->firstOrCreate(
                ['school_id' => $school->id, 'academic_year_id' => $year->id, 'name' => 'Term 1'],
                ['start_date' => '2025-09-01', 'end_date' => '2025-12-20', 'is_current' => true]
            );

            AcademicTerm::withoutGlobalScopes()->firstOrCreate(
                ['school_id' => $school->id, 'academic_year_id' => $year->id, 'name' => 'Term 2'],
                ['start_date' => '2026-01-06', 'end_date' => '2026-06-30', 'is_current' => false]
            );
        }

        $config->flushCache($school);
    }
}
