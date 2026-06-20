<?php

namespace Database\Seeders;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Section;
use App\Models\Student;
use App\Models\Teacher;
use App\Services\AttendanceService;
use Database\Seeders\Support\ResolvesDemoSchool;
use Illuminate\Database\Seeder;

class AttendanceSeeder extends Seeder
{
    use ResolvesDemoSchool;

    public function run(): void
    {
        $school = $this->resolveSchool();
        if (! $school) {
            return;
        }

        $service = app(AttendanceService::class);
        $service->saveSettings($school, config('attendance.defaults'));

        $section = Section::withoutGlobalScopes()->where('school_id', $school->id)->first();
        if (! $section) {
            return;
        }

        $date = now()->toDateString();
        $students = Student::withoutGlobalScopes()
            ->where('section_id', $section->id)
            ->limit(8)
            ->get();

        foreach ($students as $i => $student) {
            $status = match ($i % 5) {
                0 => AttendanceStatus::Present,
                1 => AttendanceStatus::Present,
                2 => AttendanceStatus::Late,
                3 => AttendanceStatus::Absent,
                default => AttendanceStatus::Present,
            };

            Attendance::withoutGlobalScopes()->updateOrCreate(
                ['student_id' => $student->id, 'date' => $date],
                [
                    'school_id' => $school->id,
                    'section_id' => $section->id,
                    'status' => $status,
                    'method' => 'manual',
                    'check_in_at' => now(),
                ],
            );
        }

        $teacher = Teacher::withoutGlobalScopes()->where('school_id', $school->id)->with('user')->first();
        $marker = $teacher?->user ?? \App\Models\User::withoutGlobalScopes()->where('school_id', $school->id)->first();
        if ($teacher && $marker) {
            $service->saveTeacherAttendance(
                $school->id,
                $date,
                [$teacher->id => AttendanceStatus::Present->value],
                $marker,
            );
        }

        $this->seedInfo("AttendanceSeeder: demo attendance for {$school->name}.");
    }
}
