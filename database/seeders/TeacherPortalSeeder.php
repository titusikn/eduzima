<?php

namespace Database\Seeders;

use App\Models\AcademicTerm;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Notifications\ParentPortalNotification;
use App\Services\AcademicService;
use Database\Seeders\Support\ResolvesDemoSchool;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TeacherPortalSeeder extends Seeder
{
    use ResolvesDemoSchool;

    public function run(): void
    {
        $user = User::where('email', 'teacher@demoacademy.edu')->first();

        if (! $user) {
            $this->seedWarn('TeacherPortalSeeder: user teacher@demoacademy.edu not found. Run AdminUserSeeder first.');

            return;
        }

        $school = $this->resolveSchool('teacher@demoacademy.edu');

        if (! $school) {
            $this->seedWarn('TeacherPortalSeeder: no school found. Run SchoolSeeder first.');

            return;
        }

        $this->seedInfo("TeacherPortalSeeder: using school \"{$school->name}\" (slug: {$school->slug})");

        $teacher = Teacher::withoutGlobalScopes()->firstOrCreate(
            ['school_id' => $school->id, 'user_id' => $user->id],
            [
                'employee_id' => 'TCH-001',
                'qualification' => 'B.Ed Mathematics',
                'joining_date' => '2022-09-01',
            ],
        );

        $this->seedInfo("TeacherPortalSeeder: teacher record #{$teacher->id} linked to user #{$user->id}");

        $section = $this->resolveSection($school, 'Section A');

        if (! $section) {
            $this->seedWarn('TeacherPortalSeeder: no class arm found for this school. Teacher profile created; assign sections in Academic Management.');

            return;
        }

        $this->seedInfo("TeacherPortalSeeder: assigning to arm \"{$section->name}\"");

        $section->update(['class_teacher_id' => $teacher->id]);

        $subjects = Subject::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('is_active', true)
            ->limit(2)
            ->get();

        if ($subjects->isEmpty()) {
            $this->seedWarn('TeacherPortalSeeder: no subjects found. Run AcademicSeeder or add subjects in admin.');

            return;
        }

        foreach ($subjects as $subject) {
            DB::table('section_subject')->updateOrInsert(
                [
                    'section_id' => $section->id,
                    'subject_id' => $subject->id,
                ],
                [
                    'teacher_id' => $teacher->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            );
        }

        $this->seedInfo('TeacherPortalSeeder: assigned '.$subjects->count().' subject(s) to '.$section->name);

        $term = AcademicTerm::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('is_current', true)
            ->first();

        $section->load('subjects');
        if ($section->subjects->isNotEmpty()) {
            try {
                app(AcademicService::class)->generateTimetable($school, $section, $term?->id);
                $this->seedInfo('TeacherPortalSeeder: timetable generated.');
            } catch (\Throwable $e) {
                $this->seedWarn('TeacherPortalSeeder: timetable skipped — '.$e->getMessage());
            }
        }

        if ($user->notifications()->count() === 0) {
            $user->notify(new ParentPortalNotification(
                'Staff meeting',
                'All teachers are invited to the staff meeting this Friday at 2:00 PM.',
                'announcement',
            ));
        }

        $this->seedInfo('TeacherPortalSeeder: done.');
    }
}
