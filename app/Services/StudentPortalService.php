<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\CbtExamAttempt;
use App\Models\LearningAssignment;
use App\Models\ResultSummary;
use App\Models\Student;
use App\Models\StudyMaterial;
use App\Models\Timetable;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class StudentPortalService
{
    public function __construct(
        protected CbtService $cbt,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function dashboardOverview(Student $student, User $user): array
    {
        $student->loadMissing(['section.schoolClass', 'school']);

        $monthStart = now()->startOfMonth();
        $attendanceMonth = $this->attendanceForPeriod($student, $monthStart, now());

        $latestResult = ResultSummary::withoutGlobalScopes()
            ->where('student_id', $student->id)
            ->with('batch')
            ->whereHas('batch', fn ($q) => $q->where('is_published', true))
            ->get()
            ->sortByDesc(fn (ResultSummary $s) => $s->batch?->published_at ?? $s->created_at)
            ->first();

        $assignments = $this->cbt->assignmentsForStudent($student);
        $pendingAssignments = $assignments->filter(
            fn (LearningAssignment $a) => $a->submissions->isEmpty()
        )->count();

        $materialsCount = $student->section_id
            ? StudyMaterial::withoutGlobalScopes()
                ->where('school_id', $student->school_id)
                ->where('section_id', $student->section_id)
                ->where('is_published', true)
                ->count()
            : 0;

        $recentAttempts = CbtExamAttempt::query()
            ->where('student_id', $student->id)
            ->with('exam.subject')
            ->latest()
            ->limit(5)
            ->get();

        $todaySlots = $this->todayTimetable($student);

        return [
            'student' => $student,
            'class_label' => $this->classLabel($student),
            'attendance_month' => $attendanceMonth,
            'latest_result' => $latestResult,
            'open_exams' => $this->cbt->availableExamsForStudent($student)->count(),
            'upcoming_exams' => $this->cbt->upcomingExamsForStudent($student)->count(),
            'pending_assignments' => $pendingAssignments,
            'materials_count' => $materialsCount,
            'recent_attempts' => $recentAttempts,
            'today_timetable' => $todaySlots,
            'unread_notifications' => $user->unreadNotifications()->count(),
            'published_results_count' => ResultSummary::withoutGlobalScopes()
                ->where('student_id', $student->id)
                ->whereHas('batch', fn ($q) => $q->where('is_published', true))
                ->distinct()
                ->count('result_batch_id'),
        ];
    }

    /**
     * @return array{total: int, present: int, absent: int, late: int, excused: int, rate: float|null, records: Collection}
     */
    public function attendanceForPeriod(Student $student, Carbon $from, Carbon $to): array
    {
        $records = Attendance::withoutGlobalScopes()
            ->where('student_id', $student->id)
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->orderByDesc('date')
            ->get();

        $total = $records->count();
        $present = $records->where('status', AttendanceStatus::Present)->count();
        $late = $records->where('status', AttendanceStatus::Late)->count();
        $absent = $records->where('status', AttendanceStatus::Absent)->count();
        $excused = $records->where('status', AttendanceStatus::Excused)->count();
        $countedPresent = $present + $late;
        $rate = $total > 0 ? round(($countedPresent / $total) * 100, 1) : null;

        return [
            'total' => $total,
            'present' => $present,
            'late' => $late,
            'absent' => $absent,
            'excused' => $excused,
            'rate' => $rate,
            'records' => $records->take(7),
        ];
    }

    /** @return Collection<int, Timetable> */
    public function todayTimetable(Student $student): Collection
    {
        if (! $student->section_id) {
            return collect();
        }

        return Timetable::withoutGlobalScopes()
            ->where('section_id', $student->section_id)
            ->where('day_of_week', strtolower(now()->format('l')))
            ->with(['subject', 'teacher'])
            ->orderBy('period')
            ->get();
    }

    public function classLabel(Student $student): ?string
    {
        $class = $student->section?->schoolClass?->name;
        $section = $student->section?->name;

        if ($class && $section) {
            return "{$class} — {$section}";
        }

        return $class ?? $section;
    }

}
