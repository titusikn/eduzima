<?php

namespace App\Services;

use App\Enums\ResultBatchStatus;
use App\Enums\StudentStatus;
use App\Models\HomeworkAssignment;
use App\Models\ResultBatch;
use App\Models\Section;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\Timetable;
use App\Models\User;
use Illuminate\Support\Collection;
class TeacherPortalService
{
    public function __construct(
        protected TeacherAssignmentService $assignments,
        protected AcademicService $academic,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function dashboardOverview(Teacher $teacher, User $user): array
    {
        $sectionIds = $this->assignments->sectionIdsForTeacher($teacher);
        $sections = $this->assignments->sectionsForUser($teacher->school_id, $user);
        $assignedClasses = $this->assignments->assignedClassesOverview($teacher, $user);
        $subjectAssignments = $this->assignments->subjectAssignments($teacher);
        $classTeacherSections = $this->assignments->classTeacherSections($teacher);

        $studentCount = $sectionIds === []
            ? 0
            : Student::withoutGlobalScopes()
                ->where('school_id', $teacher->school_id)
                ->whereIn('section_id', $sectionIds)
                ->where('status', StudentStatus::Active)
                ->count();

        $resultSheets = ResultBatch::withoutGlobalScopes()
            ->where('school_id', $teacher->school_id)
            ->whereIn('section_id', $sectionIds ?: [-1])
            ->whereIn('status', [ResultBatchStatus::Draft, ResultBatchStatus::Submitted])
            ->count();

        $homeworkCount = HomeworkAssignment::withoutGlobalScopes()
            ->where('school_id', $teacher->school_id)
            ->whereIn('section_id', $sectionIds ?: [-1])
            ->where('is_published', true)
            ->where('due_date', '>=', now()->startOfDay())
            ->count();

        $todaySlots = Timetable::withoutGlobalScopes()
            ->where('teacher_id', $teacher->id)
            ->where('day_of_week', strtolower(now()->format('l')))
            ->with(['section.schoolClass', 'subject'])
            ->orderBy('period')
            ->get();

        return [
            'sections' => $sections,
            'assigned_classes' => $assignedClasses,
            'class_count' => $assignedClasses->count(),
            'section_count' => $sections->count(),
            'subject_assignments' => $subjectAssignments,
            'subject_count' => $subjectAssignments->count(),
            'class_teacher_sections' => $classTeacherSections,
            'student_count' => $studentCount,
            'pending_results' => $resultSheets,
            'active_homework' => $homeworkCount,
            'today_timetable' => $todaySlots,
            'unread_notifications' => $user->unreadNotifications()->count(),
        ];
    }

    /**
     * @return array{students: Collection, records: array<int, string>}
     */
    public function attendanceGrid(int $sectionId, string $date, User $user): array
    {
        abort_unless($this->assignments->canAccessSection($user, $sectionId), 403);

        return app(AttendanceService::class)->studentGrid($sectionId, $date);
    }

    /**
     * @param  array<int, string>  $records  student_id => status
     */
    public function saveAttendance(int $sectionId, string $date, array $records, User $user): void
    {
        abort_unless($user->can('attendance.manage'), 403);
        abort_unless($this->assignments->canAccessSection($user, $sectionId), 403);

        app(AttendanceService::class)->saveStudentAttendance($sectionId, $date, $records, $user);
    }

    public function homeworkForTeacher(Teacher $teacher, User $user): Collection
    {
        $sectionIds = $this->assignments->sectionIdsForTeacher($teacher);

        return HomeworkAssignment::withoutGlobalScopes()
            ->where('school_id', $teacher->school_id)
            ->where(function ($q) use ($teacher, $sectionIds) {
                $q->where('teacher_id', $teacher->id)
                    ->orWhereIn('section_id', $sectionIds);
            })
            ->with(['section.schoolClass', 'subject'])
            ->orderByDesc('due_date')
            ->get()
            ->filter(fn (HomeworkAssignment $hw) => $this->assignments->canAccessSection($user, $hw->section_id))
            ->values();
    }

    public function createHomework(Teacher $teacher, User $user, array $data): HomeworkAssignment
    {
        abort_unless($this->assignments->canAccessSection($user, (int) $data['section_id']), 403);

        $subjectId = (int) $data['subject_id'];
        $allowed = $this->assignments->subjectsForSection($teacher, (int) $data['section_id'])
            ->pluck('id')
            ->contains($subjectId);

        abort_unless($allowed, 403, 'You are not assigned to teach this subject in this class.');

        $section = Section::withoutGlobalScopes()->find($data['section_id']);
        abort_unless(
            $section && (int) $section->school_id === (int) $teacher->school_id,
            403,
            'The selected class arm does not belong to your school.'
        );

        return HomeworkAssignment::withoutGlobalScopes()->create([
            'school_id' => $teacher->school_id,
            'section_id' => $section->id,
            'subject_id' => $subjectId,
            'teacher_id' => $teacher->id,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'due_date' => $data['due_date'],
            'max_score' => (int) ($data['max_score'] ?? 100),
            'is_published' => $data['is_published'] ?? true,
        ]);
    }

    public function deleteHomework(HomeworkAssignment $homework, Teacher $teacher, User $user): void
    {
        abort_unless($homework->teacher_id === $teacher->id || $this->assignments->isClassTeacherOf($teacher, $homework->section_id), 403);
        abort_unless($this->assignments->canAccessSection($user, $homework->section_id), 403);
        $homework->delete();
    }

    public function timetableForTeacher(Teacher $teacher, ?int $sectionId = null): Collection
    {
        $query = Timetable::withoutGlobalScopes()
            ->where('school_id', $teacher->school_id)
            ->where('teacher_id', $teacher->id)
            ->with(['section.schoolClass', 'subject', 'academicSession']);

        if ($sectionId) {
            $query->where('section_id', $sectionId);
        }

        return $query->orderBy('day_of_week')->orderBy('period')->get();
    }

    public function timetableGrid(Collection $slots): array
    {
        $schoolId = $slots->first()?->school_id;
        $settings = $schoolId
            ? app(TimetableSchedulingService::class)->settingsForSchool($schoolId)
            : null;

        return app(TimetableSchedulingService::class)->buildGrid($slots, $settings);
    }

    public function notificationsFor(User $user, int $limit = 50): Collection
    {
        return $user->notifications()->latest()->limit($limit)->get();
    }

    public function updateTeacherProfile(Teacher $teacher, array $data): Teacher
    {
        $teacher->update([
            'employee_id' => $data['employee_id'] ?? $teacher->employee_id,
            'qualification' => $data['qualification'] ?? $teacher->qualification,
            'joining_date' => $data['joining_date'] ?? $teacher->joining_date,
        ]);

        return $teacher->fresh('user');
    }
}
