<?php

namespace Database\Seeders;

use App\Enums\AttendanceStatus;
use App\Enums\FeeStatus;
use App\Models\Attendance;
use App\Models\Fee;
use App\Models\FeeStructure;
use App\Models\HomeworkAssignment;
use App\Models\HomeworkSubmission;
use App\Models\ParentMessage;
use App\Models\ParentModel;
use App\Models\School;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Notifications\ParentPortalNotification;
use Illuminate\Database\Seeder;

class ParentPortalSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::where('slug', 'demo-academy')->first();
        if (! $school) {
            return;
        }

        $parent = ParentModel::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->whereHas('user', fn ($q) => $q->where('email', 'parent@demoacademy.edu'))
            ->first();

        $student = Student::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('email', 'student@demoacademy.edu')
            ->first();

        if (! $parent || ! $student || ! $student->section_id) {
            return;
        }

        $section = Section::withoutGlobalScopes()->find($student->section_id);
        $admin = User::where('email', 'admin@demoacademy.edu')->first();
        $teacher = Teacher::withoutGlobalScopes()->where('school_id', $school->id)->first();
        $subject = Subject::withoutGlobalScopes()->where('school_id', $school->id)->first();

        $feeStructure = FeeStructure::withoutGlobalScopes()->firstOrCreate(
            ['school_id' => $school->id, 'name' => 'Tuition — Term 1'],
            [
                'class_id' => $section?->class_id,
                'amount' => 150000,
                'frequency' => 'termly',
                'description' => 'Term 1 tuition',
                'is_active' => true,
            ],
        );

        Fee::withoutGlobalScopes()->firstOrCreate(
            ['school_id' => $school->id, 'student_id' => $student->id, 'fee_structure_id' => $feeStructure->id],
            [
                'amount' => 150000,
                'paid_amount' => 75000,
                'due_date' => now()->addDays(14),
                'status' => FeeStatus::Partial,
            ],
        );

        for ($i = 0; $i < 12; $i++) {
            $date = now()->startOfMonth()->addDays($i * 2);
            if ($date->isFuture()) {
                break;
            }

            Attendance::withoutGlobalScopes()->firstOrCreate(
                ['student_id' => $student->id, 'date' => $date->toDateString()],
                [
                    'school_id' => $school->id,
                    'section_id' => $student->section_id,
                    'status' => $i % 7 === 0 ? AttendanceStatus::Absent : ($i % 5 === 0 ? AttendanceStatus::Late : AttendanceStatus::Present),
                    'marked_by' => $admin?->id,
                ],
            );
        }

        $mathHw = HomeworkAssignment::withoutGlobalScopes()->firstOrCreate(
            ['school_id' => $school->id, 'section_id' => $student->section_id, 'title' => 'Mathematics — Chapter 5 exercises'],
            [
                'subject_id' => $subject?->id,
                'teacher_id' => $teacher?->id,
                'description' => 'Complete exercises 1–20 from the textbook. Show all working.',
                'due_date' => now()->addDays(3),
                'max_score' => 100,
                'is_published' => true,
            ],
        );

        HomeworkAssignment::withoutGlobalScopes()->firstOrCreate(
            ['school_id' => $school->id, 'section_id' => $student->section_id, 'title' => 'English — Essay draft'],
            [
                'subject_id' => $subject?->id,
                'teacher_id' => $teacher?->id,
                'description' => 'Write a 500-word essay on "My role model".',
                'due_date' => now()->addDays(7),
                'max_score' => 50,
                'is_published' => true,
            ],
        );

        HomeworkSubmission::firstOrCreate(
            [
                'homework_assignment_id' => $mathHw->id,
                'student_id' => $student->id,
            ],
            [
                'content' => 'Completed exercises 1–20. All steps shown in workbook pages 45–52.',
                'status' => 'submitted',
                'submitted_at' => now()->subDay(),
            ],
        );

        if ($admin) {
            ParentMessage::withoutGlobalScopes()->firstOrCreate(
                [
                    'parent_id' => $parent->id,
                    'subject' => 'Welcome to the parent portal',
                    'is_from_parent' => false,
                ],
                [
                    'school_id' => $school->id,
                    'student_id' => $student->id,
                    'sender_id' => $admin->id,
                    'body' => 'You can now track attendance, fees, homework, and results for your child from this portal.',
                ],
            );
        }

        $parentUser = $parent->user;
        if ($parentUser && $parentUser->notifications()->count() === 0) {
            $parentUser->notify(new ParentPortalNotification(
                'PTA meeting scheduled',
                'The next PTA meeting is on '.now()->addDays(10)->format('F j, Y').' at 10:00 AM in the main hall.',
                'event',
            ));
            $parentUser->notify(new ParentPortalNotification(
                'Fee reminder',
                'Term 1 tuition balance is due in two weeks. View Fees for details.',
                'fees',
            ));
        }
    }
}
