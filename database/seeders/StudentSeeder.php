<?php

namespace Database\Seeders;

use App\Enums\StudentStatus;
use App\Models\ParentModel;
use App\Models\School;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Services\StudentService;
use Illuminate\Database\Seeder;

class StudentSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::where('slug', 'demo-academy')->first();
        if (! $school) {
            return;
        }

        $section = Section::withoutGlobalScopes()->where('school_id', $school->id)->first();
        $studentUser = User::where('email', 'student@demoacademy.edu')->first();
        $parentUser = User::where('email', 'parent@demoacademy.edu')->first();
        $service = app(StudentService::class);

        $parent = null;
        if ($parentUser) {
            $parent = ParentModel::withoutGlobalScopes()->firstOrCreate(
                ['school_id' => $school->id, 'user_id' => $parentUser->id],
                ['relation' => 'father', 'occupation' => 'Engineer']
            );
        }

        $student = Student::withoutGlobalScopes()->firstOrCreate(
            ['school_id' => $school->id, 'email' => 'student@demoacademy.edu'],
            [
                'user_id' => $studentUser?->id,
                'section_id' => $section?->id,
                'parent_id' => $parent?->id,
                'admission_number' => $service->generateAdmissionNumber($school),
                'first_name' => 'Alex',
                'last_name' => 'Student',
                'phone' => '+1-555-0104',
                'gender' => 'male',
                'status' => StudentStatus::Active,
                'registration_source' => 'admin',
                'admission_date' => now(),
                'blood_group' => 'O+',
            ]
        );

        $service->syncEmergencyContacts($student, [
            ['name' => 'Mary Parent', 'phone' => '+1-555-0103', 'relationship' => 'Mother', 'email' => 'parent@demoacademy.edu', 'is_primary' => true],
        ]);
    }
}
