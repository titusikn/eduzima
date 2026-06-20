<?php

namespace Database\Seeders;

use App\Models\Classroom;
use App\Models\Section;
use App\Services\TimetableSchedulingService;
use Database\Seeders\Support\ResolvesDemoSchool;
use Illuminate\Database\Seeder;

class TimetableSeeder extends Seeder
{
    use ResolvesDemoSchool;

    public function run(): void
    {
        $school = $this->resolveSchool();
        if (! $school) {
            return;
        }

        $scheduler = app(TimetableSchedulingService::class);
        $scheduler->saveSettings($school, []);

        foreach (['Room 101', 'Room 102', 'Science Lab', 'ICT Lab'] as $name) {
            Classroom::withoutGlobalScopes()->firstOrCreate(
                ['school_id' => $school->id, 'name' => $name],
                ['code' => str_replace(' ', '', $name), 'capacity' => 40, 'is_active' => true],
            );
        }

        $section = Section::withoutGlobalScopes()->where('school_id', $school->id)->first();
        if ($section && $section->subjects()->count() > 0) {
            try {
                $scheduler->generateSmart($school, $section);
                $this->seedInfo("TimetableSeeder: smart timetable for {$section->name}.");
            } catch (\Throwable $e) {
                $this->seedWarn('TimetableSeeder: '.$e->getMessage());
            }
        }
    }
}
