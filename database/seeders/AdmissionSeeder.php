<?php

namespace Database\Seeders;

use App\Models\AdmissionClassConfig;
use App\Models\AdmissionSetting;
use App\Models\School;
use App\Models\SchoolClass;
use Illuminate\Database\Seeder;

class AdmissionSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::query()->where('slug', 'demo-academy')->first();

        if (! $school) {
            return;
        }

        AdmissionSetting::withoutGlobalScopes()->updateOrCreate(
            ['school_id' => $school->id],
            [
                'portal_intro' => 'Welcome to Demo Academy online admission. Complete all five steps to submit your application.',
                'instructions' => 'Upload clear PDF or image copies of required documents. Maximum 5MB per file except passport photo (2MB).',
                'entrance_exam_enabled' => true,
                'application_deadline' => now()->addMonths(3),
            ]
        );

        $classes = SchoolClass::withoutGlobalScopes()->where('school_id', $school->id)->get();

        foreach ($classes as $class) {
            AdmissionClassConfig::withoutGlobalScopes()->updateOrCreate(
                ['school_id' => $school->id, 'class_id' => $class->id],
                [
                    'quota' => 50,
                    'is_open' => true,
                    'entrance_exam_required' => str_contains(strtolower($class->name), 'jss') || str_contains(strtolower($class->name), 'ss'),
                ]
            );
        }
    }
}
