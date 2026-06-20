<?php

namespace Database\Seeders;

use App\Enums\SchoolStatus;
use App\Models\AcademicYear;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use Illuminate\Database\Seeder;

class SchoolSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::firstOrCreate(
            ['slug' => 'demo-academy'],
            [
                'name' => 'Demo Academy',
                'email' => 'info@demoacademy.edu',
                'phone' => '+1-555-0100',
                'address' => '123 Education Lane',
                'city' => 'Springfield',
                'state' => 'IL',
                'status' => SchoolStatus::Active,
                'admission_enabled' => true,
                'registration_enabled' => true,
            ]
        );

        $year = AcademicYear::withoutGlobalScopes()->firstOrCreate(
            ['school_id' => $school->id, 'name' => '2025-2026'],
            ['start_date' => '2025-09-01', 'end_date' => '2026-06-30', 'is_current' => true]
        );

        $class = SchoolClass::withoutGlobalScopes()->firstOrCreate(
            ['school_id' => $school->id, 'name' => 'Grade 10'],
            ['code' => 'G10']
        );

        Section::withoutGlobalScopes()->firstOrCreate(
            ['school_id' => $school->id, 'class_id' => $class->id, 'name' => 'Section A'],
            ['room' => '101']
        );
    }
}
