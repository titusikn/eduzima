<?php

namespace App\Services;

use App\Models\HomeworkAssignment;
use App\Models\HomeworkSubmission;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class HomeworkService
{
    public function __construct(
        protected TeacherAssignmentService $assignments,
    ) {}

    public function findForTeacher(string $uuid, Teacher $teacher, User $user): HomeworkAssignment
    {
        $homework = HomeworkAssignment::withoutGlobalScopes()
            ->where('uuid', $uuid)
            ->where('school_id', $teacher->school_id)
            ->with(['section.schoolClass', 'subject', 'teacher'])
            ->firstOrFail();

        $this->authorizeView($homework, $user);

        return $homework;
    }

    public function authorizeView(HomeworkAssignment $homework, User $user): void
    {
        abort_unless($this->assignments->canAccessSection($user, $homework->section_id), 403);
    }

    public function authorizeManage(HomeworkAssignment $homework, Teacher $teacher, User $user): void
    {
        $this->authorizeView($homework, $user);
        abort_unless(
            $homework->teacher_id === $teacher->id
                || $this->assignments->isClassTeacherOf($teacher, $homework->section_id),
            403
        );
    }

    public function updateHomework(HomeworkAssignment $homework, Teacher $teacher, User $user, array $data): HomeworkAssignment
    {
        $this->authorizeManage($homework, $teacher, $user);
        abort_unless($this->assignments->canAccessSection($user, (int) $data['section_id']), 403);

        $subjectId = (int) $data['subject_id'];
        $allowed = $this->assignments->subjectsForSection($teacher, (int) $data['section_id'])
            ->pluck('id')
            ->contains($subjectId);

        abort_unless($allowed, 403, 'You are not assigned to teach this subject in this class.');

        $homework->update([
            'section_id' => $data['section_id'],
            'subject_id' => $subjectId,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'due_date' => $data['due_date'],
            'max_score' => (int) ($data['max_score'] ?? 100),
            'is_published' => $data['is_published'] ?? true,
        ]);

        return $homework->fresh(['section.schoolClass', 'subject']);
    }

    /** @return Collection<int, HomeworkSubmission> */
    public function submissionsForHomework(HomeworkAssignment $homework): Collection
    {
        return HomeworkSubmission::query()
            ->where('homework_assignment_id', $homework->id)
            ->with(['student.section.schoolClass'])
            ->orderByDesc('submitted_at')
            ->get();
    }

    public function submissionCount(HomeworkAssignment $homework): int
    {
        return HomeworkSubmission::query()
            ->where('homework_assignment_id', $homework->id)
            ->count();
    }

    /**
     * @param  array{score?: string|null, feedback?: string|null}  $data
     */
    public function updateSubmissionScore(
        HomeworkAssignment $homework,
        HomeworkSubmission $submission,
        Teacher $teacher,
        User $user,
        array $data,
    ): HomeworkSubmission {
        $this->authorizeView($homework, $user);
        abort_unless($submission->homework_assignment_id === $homework->id, 404);

        $score = $data['score'] ?? null;
        $feedback = array_key_exists('feedback', $data)
            ? ($data['feedback'] ?? null)
            : $submission->feedback;

        if ($score === '' || $score === null) {
            $submission->update(['feedback' => $feedback]);

            return $submission->fresh();
        }

        $scoreValue = (float) $score;
        if ($scoreValue < 0 || $scoreValue > $homework->max_score) {
            throw ValidationException::withMessages([
                'score' => ["Score must be between 0 and {$homework->max_score}."],
            ]);
        }

        $submission->update([
            'score' => $scoreValue,
            'feedback' => $feedback,
            'status' => 'graded',
        ]);

        return $submission->fresh();
    }

    public function submitHomework(HomeworkAssignment $homework, Student $student, string $content): HomeworkSubmission
    {
        abort_unless($homework->is_published, 403, 'This assignment is not open for submission.');
        abort_unless($homework->section_id === $student->section_id, 403);
        abort_unless(trim($content) !== '', 422, 'Please enter your submission.');

        return HomeworkSubmission::updateOrCreate(
            [
                'homework_assignment_id' => $homework->id,
                'student_id' => $student->id,
            ],
            [
                'content' => $content,
                'status' => 'submitted',
                'submitted_at' => now(),
            ]
        );
    }

    /** @return Collection<int, array<string, mixed>> */
    public function exportRows(HomeworkAssignment $homework): Collection
    {
        return $this->submissionsForHomework($homework)->map(function (HomeworkSubmission $submission) use ($homework) {
            $student = $submission->student;
            $section = $student?->section;

            return [
                'student_name' => $student?->fullName() ?? '',
                'admission_number' => $student?->admission_number ?? '',
                'class_arm' => $section
                    ? trim(($section->schoolClass?->name ?? '').' — '.($section->name ?? ''))
                    : '',
                'submitted_at' => $submission->submitted_at?->format('Y-m-d H:i:s') ?? '',
                'score' => $submission->score !== null ? (string) $submission->score : '',
                'max_score' => (string) $homework->max_score,
                'feedback' => $submission->feedback ?? '',
                'status' => $submission->status,
            ];
        });
    }

    public function exportFilename(HomeworkAssignment $homework): string
    {
        $slug = Str::slug($homework->title);

        return "homework-submissions-{$slug}-".now()->format('Y-m-d').'.csv';
    }

    /** @return Collection<int, HomeworkAssignment> */
    public function publishedForStudent(Student $student): Collection
    {
        if (! $student->section_id) {
            return collect();
        }

        return HomeworkAssignment::withoutGlobalScopes()
            ->where('school_id', $student->school_id)
            ->where('section_id', $student->section_id)
            ->where('is_published', true)
            ->with(['subject', 'submissions' => fn ($q) => $q->where('student_id', $student->id)])
            ->orderBy('due_date')
            ->get();
    }
}
