<?php

namespace App\Services;

use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Enums\StudentStatus;
use App\Services\AcademicService;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TeacherAssignmentService
{
    public function __construct(
        protected AcademicService $academic,
    ) {}

    /**
     * Section IDs where the user is the class teacher (form master).
     * Returns null when the user is not a teacher (no scoping).
     *
     * @return list<int>|null
     */
    public function classTeacherSectionIdsForUser(?User $user): ?array
    {
        if (! $user || ! $user->hasRole('teacher')) {
            return null;
        }

        $teacher = Teacher::withoutGlobalScopes()
            ->where('user_id', $user->id)
            ->first();

        if (! $teacher) {
            return [];
        }

        return $this->classTeacherSections($teacher)->pluck('id')->all();
    }

    public function isClassTeacherOfStudent(?User $user, Student $student): bool
    {
        if (! $student->section_id) {
            return false;
        }

        $sectionIds = $this->classTeacherSectionIdsForUser($user);

        return $sectionIds !== null && in_array($student->section_id, $sectionIds, true);
    }

    public function sectionsForClassTeacher(int $schoolId, ?User $user): Collection
    {
        $sectionIds = $this->classTeacherSectionIdsForUser($user);

        $query = Section::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->with('schoolClass')
            ->orderBy('name');

        if ($sectionIds !== null) {
            if ($sectionIds === []) {
                return collect();
            }

            $query->whereIn('id', $sectionIds);
        }

        return $query->get();
    }

    public function classesForClassTeacher(int $schoolId, ?User $user): Collection
    {
        return $this->sectionsForClassTeacher($schoolId, $user)
            ->pluck('schoolClass')
            ->filter()
            ->unique('id')
            ->sortBy('name')
            ->values();
    }

    /**
     * Section IDs a teacher may access (class teacher or subject teacher).
     * Returns null when the user is not a teacher (no scoping).
     *
     * @return list<int>|null
     */
    public function sectionIdsForUser(?User $user): ?array
    {
        if (! $user || ! $user->hasRole('teacher')) {
            return null;
        }

        $teacher = Teacher::withoutGlobalScopes()
            ->where('user_id', $user->id)
            ->first();

        if (! $teacher) {
            return [];
        }

        return $this->sectionIdsForTeacher($teacher);
    }

    /**
     * @return list<int>
     */
    public function sectionIdsForTeacher(Teacher $teacher): array
    {
        $asClassTeacher = Section::withoutGlobalScopes()
            ->where('school_id', $teacher->school_id)
            ->where('class_teacher_id', $teacher->id)
            ->pluck('id');

        $asSubjectTeacher = DB::table('section_subject')
            ->join('sections', 'sections.id', '=', 'section_subject.section_id')
            ->where('section_subject.teacher_id', $teacher->id)
            ->where('sections.school_id', $teacher->school_id)
            ->pluck('section_subject.section_id');

        return $asClassTeacher->merge($asSubjectTeacher)->unique()->values()->all();
    }

    public function sectionsForUser(int $schoolId, ?User $user): Collection
    {
        $sectionIds = $this->sectionIdsForUser($user);

        $query = Section::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->with('schoolClass')
            ->orderBy('name');

        if ($sectionIds !== null) {
            if ($sectionIds === []) {
                return collect();
            }

            $query->whereIn('id', $sectionIds);
        }

        return $query->get();
    }

    public function classesForUser(int $schoolId, ?User $user): Collection
    {
        $sections = $this->sectionsForUser($schoolId, $user);

        return $sections
            ->pluck('schoolClass')
            ->filter()
            ->unique('id')
            ->sortBy('name')
            ->values();
    }

    /**
     * Assigned classes grouped with arms, roles, subjects, and student counts.
     *
     * @return Collection<int, array{
     *     class: \App\Models\SchoolClass|null,
     *     class_name: string,
     *     arms: Collection<int, array{
     *         section: Section,
     *         is_class_teacher: bool,
     *         subjects: list<string>,
     *         student_count: int
     *     }>,
     *     student_count: int
     * }>
     */
    public function assignedClassesOverview(Teacher $teacher, User $user): Collection
    {
        $sections = $this->sectionsForUser($teacher->school_id, $user);

        if ($sections->isEmpty()) {
            return collect();
        }

        $classTeacherSectionIds = $this->classTeacherSections($teacher)->pluck('id')->all();
        $subjectsBySection = $this->subjectAssignments($teacher)->groupBy('section_id');

        $studentCounts = Student::withoutGlobalScopes()
            ->select('section_id', DB::raw('count(*) as total'))
            ->where('school_id', $teacher->school_id)
            ->whereIn('section_id', $sections->pluck('id'))
            ->where('status', StudentStatus::Active)
            ->groupBy('section_id')
            ->pluck('total', 'section_id');

        $classOrder = $this->academic->orderedClassesForSchool($teacher->school_id)
            ->pluck('id')
            ->flip();

        return $sections
            ->groupBy(fn (Section $section) => $section->class_id)
            ->map(function (Collection $group) use ($classTeacherSectionIds, $subjectsBySection, $studentCounts) {
                $class = $group->first()?->schoolClass;

                $arms = $group
                    ->sortBy('name')
                    ->values()
                    ->map(function (Section $section) use ($classTeacherSectionIds, $subjectsBySection, $studentCounts) {
                        $subjects = collect($subjectsBySection->get($section->id, collect()))
                            ->pluck('subject_name')
                            ->unique()
                            ->values()
                            ->all();

                        return [
                            'section' => $section,
                            'is_class_teacher' => in_array($section->id, $classTeacherSectionIds, true),
                            'subjects' => $subjects,
                            'student_count' => (int) ($studentCounts[$section->id] ?? 0),
                        ];
                    });

                return [
                    'class' => $class,
                    'class_name' => $class?->name ?? 'Unknown class',
                    'arms' => $arms,
                    'student_count' => (int) $arms->sum('student_count'),
                ];
            })
            ->sortBy(fn (array $row) => $classOrder[$row['class']?->id ?? 0] ?? PHP_INT_MAX)
            ->values();
    }

    /**
     * Subject IDs a teacher may enter scores for in a section.
     * null = all subjects (admin, or class teacher for that section).
     * [] = no subjects assigned.
     *
     * @return list<int>|null
     */
    public function subjectIdsForSection(?User $user, int $sectionId): ?array
    {
        if (! $user || ! $user->hasRole('teacher')) {
            return null;
        }

        $teacher = Teacher::withoutGlobalScopes()
            ->where('user_id', $user->id)
            ->first();

        if (! $teacher) {
            return [];
        }

        $isClassTeacher = Section::withoutGlobalScopes()
            ->where('id', $sectionId)
            ->where('class_teacher_id', $teacher->id)
            ->exists();

        if ($isClassTeacher) {
            return null;
        }

        return DB::table('section_subject')
            ->where('section_id', $sectionId)
            ->where('teacher_id', $teacher->id)
            ->pluck('subject_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public function canAccessSection(?User $user, int $sectionId): bool
    {
        $sectionIds = $this->sectionIdsForUser($user);

        if ($sectionIds === null) {
            return true;
        }

        return in_array($sectionId, $sectionIds, true);
    }

    public function teacherForUser(?User $user): ?Teacher
    {
        if (! $user || ! $user->hasRole('teacher')) {
            return null;
        }

        return Teacher::withoutGlobalScopes()
            ->where('user_id', $user->id)
            ->with('user')
            ->first();
    }

    /** @return Collection<int, Section> */
    public function classTeacherSections(Teacher $teacher): Collection
    {
        return Section::withoutGlobalScopes()
            ->where('school_id', $teacher->school_id)
            ->where('class_teacher_id', $teacher->id)
            ->with('schoolClass')
            ->orderBy('name')
            ->get();
    }

    /**
     * Subject–section pairs assigned to this teacher (subject teacher role).
     *
     * @return Collection<int, object{section_id: int, subject_id: int, section_name: string, class_name: string, subject_name: string}>
     */
    public function subjectAssignments(Teacher $teacher): Collection
    {
        return DB::table('section_subject')
            ->join('sections', 'sections.id', '=', 'section_subject.section_id')
            ->join('classes', 'classes.id', '=', 'sections.class_id')
            ->join('subjects', 'subjects.id', '=', 'section_subject.subject_id')
            ->where('section_subject.teacher_id', $teacher->id)
            ->where('sections.school_id', $teacher->school_id)
            ->select([
                'section_subject.section_id',
                'section_subject.subject_id',
                'sections.name as section_name',
                'classes.name as class_name',
                'subjects.name as subject_name',
            ])
            ->orderBy('classes.name')
            ->orderBy('sections.name')
            ->get();
    }

    /** @return Collection<int, Subject> */
    public function subjectsForSection(Teacher $teacher, int $sectionId): Collection
    {
        if ($this->isClassTeacherOf($teacher, $sectionId)) {
            $section = Section::withoutGlobalScopes()->with('subjects')->find($sectionId);

            return $section?->subjects ?? collect();
        }

        $subjectIds = DB::table('section_subject')
            ->where('section_id', $sectionId)
            ->where('teacher_id', $teacher->id)
            ->pluck('subject_id');

        return Subject::withoutGlobalScopes()
            ->whereIn('id', $subjectIds)
            ->orderBy('name')
            ->get();
    }

    public function isClassTeacherOf(Teacher $teacher, int $sectionId): bool
    {
        return Section::withoutGlobalScopes()
            ->where('id', $sectionId)
            ->where('school_id', $teacher->school_id)
            ->where('class_teacher_id', $teacher->id)
            ->exists();
    }

    /** @return Collection<int, Subject> */
    public function subjectsForSectionArm(int $schoolId, ?int $sectionId): Collection
    {
        if (! $sectionId) {
            return collect();
        }

        $section = Section::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('id', $sectionId)
            ->first();

        if (! $section) {
            return collect();
        }

        return $this->academic->subjectsForClass($schoolId, $section->class_id);
    }
}
