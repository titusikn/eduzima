<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Department;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use Illuminate\Database\Seeder;

class AcademicSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::query()->where('slug', 'demo-academy')->first();

        if (! $school) {
            return;
        }

        $year = AcademicYear::withoutGlobalScopes()->firstOrCreate(
            ['school_id' => $school->id, 'name' => '2025-2026'],
            [
                'start_date' => '2025-09-01',
                'end_date' => '2026-07-31',
                'is_current' => true,
            ]
        );

        AcademicSession::withoutGlobalScopes()->firstOrCreate(
            ['school_id' => $school->id, 'name' => 'Morning'],
            ['start_time' => '08:00', 'end_time' => '13:00', 'is_active' => true]
        );

        AcademicTerm::withoutGlobalScopes()->firstOrCreate(
            ['school_id' => $school->id, 'name' => 'First Term', 'academic_year_id' => $year->id],
            [
                'start_date' => '2025-09-01',
                'end_date' => '2025-12-20',
                'is_current' => true,
            ]
        );

        $science = Department::withoutGlobalScopes()->firstOrCreate(
            ['school_id' => $school->id, 'name' => 'Sciences'],
            ['code' => 'SCI', 'is_active' => true]
        );

        Department::withoutGlobalScopes()->firstOrCreate(
            ['school_id' => $school->id, 'name' => 'Arts'],
            ['code' => 'ART', 'is_active' => true]
        );

        $class = SchoolClass::withoutGlobalScopes()->firstOrCreate(
            ['school_id' => $school->id, 'name' => 'Grade 10'],
            ['code' => 'G10', 'capacity' => 40]
        );

        foreach (['Mathematics' => 'MTH', 'English' => 'ENG', 'Physics' => 'PHY', 'Chemistry' => 'CHM'] as $name => $code) {
            $subject = Subject::withoutGlobalScopes()->firstOrCreate(
                ['school_id' => $school->id, 'code' => $code],
                [
                    'name' => $name,
                    'department_id' => in_array($code, ['PHY', 'CHM', 'MTH']) ? $science->id : null,
                    'is_active' => true,
                ]
            );

            $subject->schoolClasses()->syncWithoutDetaching([$class->id]);
        }

        Section::withoutGlobalScopes()->firstOrCreate(
            ['school_id' => $school->id, 'class_id' => $class->id, 'name' => 'Section A'],
            ['capacity' => 40, 'room' => 'Block A - 101']
        );

        Section::withoutGlobalScopes()->firstOrCreate(
            ['school_id' => $school->id, 'class_id' => $class->id, 'name' => 'Section B'],
            ['capacity' => 40, 'room' => 'Block A - 102']
        );
    }
}
