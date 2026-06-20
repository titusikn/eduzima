<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\FeeStatus;
use App\Models\Attendance;
use App\Models\Fee;
use App\Models\HomeworkAssignment;
use App\Models\LearningAssignment;
use App\Models\ParentMessage;
use App\Models\ParentModel;
use App\Models\ResultBatch;
use App\Models\ResultScore;
use App\Models\ResultSummary;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class ParentPortalService
{
    /** @return Collection<int, Student> */
    public function children(ParentModel $parent): Collection
    {
        return Student::withoutGlobalScopes()
            ->where('parent_id', $parent->id)
            ->with(['section.schoolClass'])
            ->orderBy('first_name')
            ->get();
    }

    /**
     * @param  list<int>  $studentIds
     * @return array<string, mixed>
     */
    public function dashboardOverview(ParentModel $parent, array $studentIds): array
    {
        $children = $this->children($parent);
        if ($studentIds !== []) {
            $children = $children->whereIn('id', $studentIds)->values();
        }

        $monthStart = now()->startOfMonth();
        $attendanceTotal = 0;
        $attendancePresent = 0;

        if ($studentIds !== []) {
            $records = Attendance::withoutGlobalScopes()
                ->whereIn('student_id', $studentIds)
                ->where('date', '>=', $monthStart)
                ->get();

            $attendanceTotal = $records->count();
            $attendancePresent = $records->where('status', AttendanceStatus::Present)->count()
                + $records->where('status', AttendanceStatus::Late)->count();
        }

        $attendanceRate = $attendanceTotal > 0
            ? round(($attendancePresent / $attendanceTotal) * 100, 1)
            : null;

        $feesDue = $studentIds !== []
            ? (float) Fee::withoutGlobalScopes()
                ->whereIn('student_id', $studentIds)
                ->whereIn('status', [FeeStatus::Pending, FeeStatus::Partial, FeeStatus::Overdue])
                ->get()
                ->sum(fn (Fee $fee) => $fee->balance())
            : 0;

        $homeworkDue = $this->pendingHomeworkCount($parent, $studentIds)
            + $this->pendingLearningCount($parent, $studentIds);

        $latestResults = $this->latestPublishedSummaries($studentIds);

        $unreadNotifications = 0;
        $user = $parent->user;
        if ($user) {
            $unreadNotifications = $user->unreadNotifications()->count();
        }

        return [
            'children' => $children,
            'attendance_rate' => $attendanceRate,
            'attendance_days' => $attendanceTotal,
            'fees_due' => $feesDue,
            'homework_due' => $homeworkDue,
            'unread_notifications' => $unreadNotifications,
            'latest_results' => $latestResults,
        ];
    }

    /**
     * @param  list<int>  $studentIds
     * @return Collection<int, array{student: Student, rate: float|null, records: Collection}>
     */
    public function attendanceByChild(array $studentIds, ?Carbon $from = null, ?Carbon $to = null): Collection
    {
        $from ??= now()->startOfMonth();
        $to ??= now();

        return Student::withoutGlobalScopes()
            ->whereIn('id', $studentIds)
            ->with(['section.schoolClass'])
            ->orderBy('first_name')
            ->get()
            ->map(function (Student $student) use ($from, $to) {
                $records = Attendance::withoutGlobalScopes()
                    ->where('student_id', $student->id)
                    ->whereBetween('date', [$from, $to])
                    ->orderByDesc('date')
                    ->get();

                $total = $records->count();
                $present = $records->filter(fn ($r) => in_array($r->status, [AttendanceStatus::Present, AttendanceStatus::Late], true))->count();
                $rate = $total > 0 ? round(($present / $total) * 100, 1) : null;

                return [
                    'student' => $student,
                    'rate' => $rate,
                    'records' => $records,
                    'present' => $present,
                    'absent' => $records->where('status', AttendanceStatus::Absent)->count(),
                    'late' => $records->where('status', AttendanceStatus::Late)->count(),
                ];
            });
    }

    /**
     * @param  list<int>  $studentIds
     */
    public function feesForStudents(array $studentIds): Collection
    {
        return Fee::withoutGlobalScopes()
            ->whereIn('student_id', $studentIds)
            ->with(['student.section.schoolClass', 'feeStructure', 'payments'])
            ->orderByDesc('due_date')
            ->get();
    }

    /**
     * @param  list<int>  $studentIds
     * @return Collection<int, Student>
     */
    protected function studentsForParent(ParentModel $parent, array $studentIds): Collection
    {
        return Student::withoutGlobalScopes()
            ->where('parent_id', $parent->id)
            ->when($studentIds !== [], fn ($q) => $q->whereIn('id', $studentIds))
            ->whereNotNull('section_id')
            ->with(['section.schoolClass'])
            ->orderBy('first_name')
            ->get();
    }

    /**
     * Published homework for the parent's children, including submissions and scores.
     *
     * @param  list<int>  $studentIds
     * @return Collection<int, HomeworkAssignment>
     */
    public function homeworkForParent(ParentModel $parent, array $studentIds): Collection
    {
        $students = $this->studentsForParent($parent, $studentIds);

        if ($students->isEmpty()) {
            return collect();
        }

        $sectionIds = $students->pluck('section_id')->unique()->values();
        $childIds = $students->pluck('id');

        return HomeworkAssignment::withoutGlobalScopes()
            ->where('is_published', true)
            ->where(function ($query) use ($sectionIds, $childIds) {
                $query->whereIn('section_id', $sectionIds)
                    ->orWhereHas('submissions', fn ($q) => $q->whereIn('student_id', $childIds));
            })
            ->where(function ($query) use ($childIds) {
                $query->where('due_date', '>=', now()->subDays(90))
                    ->orWhereHas('submissions', fn ($q) => $q->whereIn('student_id', $childIds));
            })
            ->with([
                'section.schoolClass',
                'subject',
                'submissions' => fn ($q) => $q->whereIn('student_id', $childIds),
            ])
            ->orderByDesc('due_date')
            ->get();
    }

    /**
     * Published CBT & E-Learning assignments with submissions and scores.
     *
     * @param  list<int>  $studentIds
     * @return Collection<int, LearningAssignment>
     */
    public function learningAssignmentsForParent(ParentModel $parent, array $studentIds): Collection
    {
        $students = $this->studentsForParent($parent, $studentIds);

        if ($students->isEmpty()) {
            return collect();
        }

        $sectionIds = $students->pluck('section_id')->unique()->values();
        $childIds = $students->pluck('id');

        return LearningAssignment::withoutGlobalScopes()
            ->where('school_id', $parent->school_id)
            ->where('is_published', true)
            ->where(function ($query) use ($sectionIds, $childIds) {
                $query->whereIn('section_id', $sectionIds)
                    ->orWhereHas('submissions', fn ($q) => $q->whereIn('student_id', $childIds));
            })
            ->where(function ($query) use ($childIds) {
                $query->where('due_date', '>=', now()->subDays(90))
                    ->orWhereHas('submissions', fn ($q) => $q->whereIn('student_id', $childIds));
            })
            ->with([
                'section.schoolClass',
                'subject',
                'submissions' => fn ($q) => $q->whereIn('student_id', $childIds),
            ])
            ->orderByDesc('due_date')
            ->get();
    }

    /**
     * @param  list<int>  $studentIds
     */
    public function pendingLearningCount(ParentModel $parent, array $studentIds): int
    {
        $students = $this->studentsForParent($parent, $studentIds);

        if ($students->isEmpty()) {
            return 0;
        }

        $childIds = $students->pluck('id');
        $sectionIds = $students->pluck('section_id')->unique();

        $assignments = LearningAssignment::withoutGlobalScopes()
            ->where('school_id', $parent->school_id)
            ->whereIn('section_id', $sectionIds)
            ->where('is_published', true)
            ->where('due_date', '>=', now()->subDays(7))
            ->with(['submissions' => fn ($q) => $q->whereIn('student_id', $childIds)])
            ->get();

        $count = 0;

        foreach ($students as $student) {
            foreach ($assignments->where('section_id', $student->section_id) as $assignment) {
                if (! $assignment->submissions->contains('student_id', $student->id)) {
                    $count++;
                }
            }
        }

        return $count;
    }

    /**
     * @param  list<int>  $studentIds
     */
    public function pendingHomeworkCount(ParentModel $parent, array $studentIds): int
    {
        $students = $this->studentsForParent($parent, $studentIds);

        if ($students->isEmpty()) {
            return 0;
        }

        $childIds = $students->pluck('id');
        $sectionIds = $students->pluck('section_id')->unique();

        $assignments = HomeworkAssignment::withoutGlobalScopes()
            ->whereIn('section_id', $sectionIds)
            ->where('is_published', true)
            ->where('due_date', '>=', now()->subDays(7))
            ->with(['submissions' => fn ($q) => $q->whereIn('student_id', $childIds)])
            ->get();

        $count = 0;

        foreach ($students as $student) {
            foreach ($assignments->where('section_id', $student->section_id) as $homework) {
                if (! $homework->submissions->contains('student_id', $student->id)) {
                    $count++;
                }
            }
        }

        return $count;
    }

    /**
     * @param  list<int>  $studentIds
     * @return Collection<int, HomeworkAssignment>
     */
    public function upcomingHomework(ParentModel $parent, array $studentIds): Collection
    {
        return $this->homeworkForParent($parent, $studentIds);
    }

    public function messagesForParent(ParentModel $parent): Collection
    {
        return ParentMessage::withoutGlobalScopes()
            ->where('parent_id', $parent->id)
            ->with(['sender', 'student'])
            ->latest()
            ->get();
    }

    public function sendMessage(ParentModel $parent, User $sender, string $subject, string $body, ?int $studentId = null): ParentMessage
    {
        return ParentMessage::withoutGlobalScopes()->create([
            'school_id' => $parent->school_id,
            'parent_id' => $parent->id,
            'student_id' => $studentId,
            'sender_id' => $sender->id,
            'subject' => $subject,
            'body' => $body,
            'is_from_parent' => true,
        ]);
    }

    public function markMessageRead(ParentMessage $message): void
    {
        if (! $message->is_from_parent && ! $message->read_at) {
            $message->update(['read_at' => now()]);
        }
    }

    public function notificationsFor(User $user, int $limit = 20): Collection
    {
        return $user->notifications()->latest()->limit($limit)->get();
    }

    public function markNotificationRead(User $user, string $id): void
    {
        $user->notifications()->where('id', $id)->first()?->markAsRead();
    }

    /**
     * @param  list<int>  $studentIds
     * @return Collection<int, array{student: Student, batch: ResultBatch, summary: ResultSummary}>
     */
    protected function latestPublishedSummaries(array $studentIds): Collection
    {
        if ($studentIds === []) {
            return collect();
        }

        $summaries = ResultSummary::withoutGlobalScopes()
            ->whereIn('student_id', $studentIds)
            ->with(['student.section.schoolClass', 'batch'])
            ->whereHas('batch', fn ($q) => $q->where('is_published', true))
            ->get()
            ->sortByDesc(fn ($s) => $s->batch?->published_at ?? $s->created_at);

        return $summaries
            ->groupBy('student_id')
            ->map(fn ($group) => $group->first())
            ->filter()
            ->map(fn (ResultSummary $summary) => [
                'student' => $summary->student,
                'batch' => $summary->batch,
                'summary' => $summary,
            ])
            ->values();
    }

    public function performanceForStudents(array $studentIds): Collection
    {
        return $this->latestPublishedSummaries($studentIds);
    }

    /**
     * @return array<string, mixed>
     */
    public function childAcademicSnapshot(Student $student, ?ParentModel $parent = null, ?Carbon $attendanceFrom = null): array
    {
        $attendanceFrom ??= now()->startOfMonth();
        $parent ??= $student->parent_id
            ? ParentModel::withoutGlobalScopes()->find($student->parent_id)
            : null;
        $attendanceTo = now();

        $records = Attendance::withoutGlobalScopes()
            ->where('student_id', $student->id)
            ->whereBetween('date', [$attendanceFrom, $attendanceTo])
            ->orderByDesc('date')
            ->get();

        $total = $records->count();
        $present = $records->filter(fn ($r) => in_array($r->status, [AttendanceStatus::Present, AttendanceStatus::Late], true))->count();
        $rate = $total > 0 ? round(($present / $total) * 100, 1) : null;

        $latestSummary = ResultSummary::withoutGlobalScopes()
            ->where('student_id', $student->id)
            ->with(['batch.academicTerm', 'batch.section.schoolClass'])
            ->whereHas('batch', fn ($q) => $q->where('is_published', true))
            ->get()
            ->sortByDesc(fn ($s) => $s->batch?->published_at ?? $s->created_at)
            ->first();

        $subjectScores = collect();
        if ($latestSummary?->batch) {
            $subjectScores = ResultScore::withoutGlobalScopes()
                ->where('result_batch_id', $latestSummary->result_batch_id)
                ->where('student_id', $student->id)
                ->with('subject')
                ->get()
                ->sortBy(fn ($score) => $score->subject?->name ?? '');
        }

        $publishedCount = ResultSummary::withoutGlobalScopes()
            ->where('student_id', $student->id)
            ->whereHas('batch', fn ($q) => $q->where('is_published', true))
            ->count();

        $feesDue = (float) Fee::withoutGlobalScopes()
            ->where('student_id', $student->id)
            ->whereIn('status', [FeeStatus::Pending, FeeStatus::Partial, FeeStatus::Overdue])
            ->get()
            ->sum(fn (Fee $fee) => $fee->balance());

        $homeworkDue = $parent
            ? $this->pendingHomeworkCount($parent, [$student->id])
                + $this->pendingLearningCount($parent, [$student->id])
            : 0;

        return [
            'student' => $student,
            'class_label' => trim(($student->section?->schoolClass?->name ?? '').' '.($student->section?->name ?? '')),
            'attendance' => [
                'rate' => $rate,
                'present' => $present,
                'absent' => $records->where('status', AttendanceStatus::Absent)->count(),
                'late' => $records->where('status', AttendanceStatus::Late)->count(),
                'total' => $total,
                'recent' => $records->take(10),
            ],
            'latest_result' => $latestSummary ? [
                'batch' => $latestSummary->batch,
                'summary' => $latestSummary,
                'scores' => $subjectScores,
            ] : null,
            'published_results_count' => $publishedCount,
            'fees_due' => $feesDue,
            'homework_due' => $homeworkDue,
        ];
    }

    /**
     * @param  Collection<int, Student>  $children
     * @return Collection<int, array<string, mixed>>
     */
    public function childrenAcademicSnapshots(Collection $children, ParentModel $parent): Collection
    {
        return $children->map(fn (Student $student) => $this->childAcademicSnapshot($student, $parent));
    }
}
