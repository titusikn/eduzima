<?php

namespace App\Services;

use App\Models\AcademicSession;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Department;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\Timetable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AcademicService
{
    public function __construct(
        protected SchoolConfigurationService $configuration,
    ) {}

    public function paginateYears(int $schoolId, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = AcademicYear::withoutGlobalScopes()->where('school_id', $schoolId);
        $this->applySearch($query, $filters, ['name']);

        return $query->orderByDesc('start_date')->paginate($perPage);
    }

    public function saveYear(School $school, array $data, ?AcademicYear $year = null): AcademicYear
    {
        return DB::transaction(function () use ($school, $data, $year) {
            if (! empty($data['is_current'])) {
                AcademicYear::withoutGlobalScopes()
                    ->where('school_id', $school->id)
                    ->update(['is_current' => false]);
            }

            $payload = [
                'school_id' => $school->id,
                'name' => $data['name'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'is_current' => $data['is_current'] ?? false,
            ];

            if ($year) {
                $year->update($payload);
                $record = $year->fresh();
            } else {
                $record = AcademicYear::withoutGlobalScopes()->create($payload);
            }

            $this->configuration->flushCache($school);

            return $record;
        });
    }

    public function paginateSessions(int $schoolId, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = AcademicSession::withoutGlobalScopes()->where('school_id', $schoolId);
        $this->applySearch($query, $filters, ['name', 'description']);

        return $query->orderBy('name')->paginate($perPage);
    }

    public function saveSession(School $school, array $data, ?AcademicSession $session = null): AcademicSession
    {
        return $this->configuration->saveSession($school, $data, $session);
    }

    public function deleteSession(School $school, AcademicSession $session): void
    {
        $this->configuration->deleteSession($school, $session);
    }

    public function paginateTerms(int $schoolId, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = AcademicTerm::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->with('academicYear');

        if (! empty($filters['year_id'])) {
            $query->where('academic_year_id', $filters['year_id']);
        }

        $this->applySearch($query, $filters, ['name']);

        return $query->orderByDesc('start_date')->paginate($perPage);
    }

    public function saveTerm(School $school, array $data, ?AcademicTerm $term = null): AcademicTerm
    {
        return $this->configuration->saveTerm($school, $data, $term);
    }

    public function deleteTerm(School $school, AcademicTerm $term): void
    {
        $this->configuration->deleteTerm($school, $term);
    }

    public function paginateDepartments(int $schoolId, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = Department::withoutGlobalScopes()->where('school_id', $schoolId);
        $this->applySearch($query, $filters, ['name', 'code']);

        if (isset($filters['active']) && $filters['active'] !== '') {
            $query->where('is_active', $filters['active'] === '1');
        }

        return $query->orderBy('name')->paginate($perPage);
    }

    public function saveDepartment(School $school, array $data, ?Department $department = null): Department
    {
        $payload = [
            'school_id' => $school->id,
            'name' => $data['name'],
            'code' => $data['code'] ?? null,
            'description' => $data['description'] ?? null,
            'is_active' => $data['is_active'] ?? true,
        ];

        if ($department) {
            $department->update($payload);

            return $department->fresh();
        }

        return Department::withoutGlobalScopes()->create($payload);
    }

    public function paginateSubjects(int $schoolId, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = Subject::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->with(['department', 'schoolClasses']);

        if (! empty($filters['department_id'])) {
            $query->where('department_id', $filters['department_id']);
        }

        if (! empty($filters['class_id'])) {
            $query->whereHas('schoolClasses', fn ($q) => $q->where('classes.id', $filters['class_id']));
        }

        $this->applySearch($query, $filters, ['name', 'code']);

        return $query->orderBy('name')->paginate($perPage);
    }

    public function saveSubject(School $school, array $data, ?Subject $subject = null): Subject
    {
        $payload = [
            'school_id' => $school->id,
            'department_id' => $data['department_id'] ?: null,
            'name' => $data['name'],
            'code' => $data['code'] ?? null,
            'description' => $data['description'] ?? null,
            'is_active' => $data['is_active'] ?? true,
        ];

        $classIds = collect($data['class_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($subject) {
            $subject->update($payload);
            $subject->schoolClasses()->sync($classIds);

            return $subject->fresh(['department', 'schoolClasses']);
        }

        $record = Subject::withoutGlobalScopes()->create($payload);
        $record->schoolClasses()->sync($classIds);

        return $record->load(['department', 'schoolClasses']);
    }

    public function subjectsForClass(int $schoolId, int $classId): Collection
    {
        return Subject::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('is_active', true)
            ->whereHas('schoolClasses', fn ($q) => $q->where('classes.id', $classId))
            ->orderBy('name')
            ->get();
    }

    public function paginateClasses(int $schoolId, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = SchoolClass::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->withCount('sections');

        $this->applySearch($query, $filters, ['name', 'code']);

        return $query->orderBy('name')->paginate($perPage);
    }

    public function saveClass(School $school, array $data, ?SchoolClass $class = null): SchoolClass
    {
        $payload = [
            'school_id' => $school->id,
            'name' => $data['name'],
            'code' => $data['code'] ?? null,
            'capacity' => $data['capacity'] ?? 40,
            'description' => $data['description'] ?? null,
        ];

        if ($class) {
            $class->update($payload);

            return $class->fresh()->loadCount('sections');
        }

        $class = SchoolClass::withoutGlobalScopes()->create($payload);
        $this->ensureDefaultSection($school, $class);

        return $class->fresh()->loadCount('sections');
    }

    public function ensureDefaultSectionsForSchool(School $school): void
    {
        SchoolClass::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->whereDoesntHave('sections')
            ->each(fn (SchoolClass $class) => $this->ensureDefaultSection($school, $class));
    }

    public function ensureDefaultSection(School $school, SchoolClass $class): Section
    {
        $existing = Section::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('class_id', $class->id)
            ->orderBy('id')
            ->first();

        if ($existing) {
            return $existing;
        }

        return Section::withoutGlobalScopes()->create([
            'school_id' => $school->id,
            'class_id' => $class->id,
            'name' => 'A',
            'capacity' => $class->capacity ?? 40,
        ]);
    }

    public function paginateSections(int $schoolId, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = Section::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->with(['schoolClass', 'classTeacher.user']);

        if (! empty($filters['class_id'])) {
            $query->where('class_id', $filters['class_id']);
        }

        $this->applySearch($query, $filters, ['name', 'room']);

        return $query->orderBy('name')->paginate($perPage);
    }

    public function saveSection(School $school, array $data, ?Section $section = null): Section
    {
        $payload = [
            'school_id' => $school->id,
            'class_id' => $data['class_id'],
            'name' => $data['name'],
            'room' => $data['room'] ?? null,
            'capacity' => $data['capacity'] ?? 40,
            'class_teacher_id' => $data['class_teacher_id'] ?: null,
        ];

        if ($section) {
            $section->update($payload);

            return $section->fresh(['schoolClass', 'classTeacher.user']);
        }

        return Section::withoutGlobalScopes()->create($payload);
    }

    public function syncSectionSubjects(Section $section, array $rows): Section
    {
        $section->loadMissing('schoolClass');

        $allowedSubjectIds = $this->subjectsForClass($section->school_id, $section->class_id)
            ->pluck('id')
            ->all();

        $sync = [];
        foreach ($rows as $row) {
            if (empty($row['subject_id'])) {
                continue;
            }

            $subjectId = (int) $row['subject_id'];

            if (! in_array($subjectId, $allowedSubjectIds, true)) {
                throw new \RuntimeException('One or more subjects are not offered for this class.');
            }

            $sync[$subjectId] = [
                'teacher_id' => ! empty($row['teacher_id']) ? (int) $row['teacher_id'] : null,
            ];
        }

        $section->subjects()->sync($sync);

        return $section->fresh(['subjects', 'schoolClass', 'classTeacher.user']);
    }

    /**
     * @param  array<int, array{section_id?: int|string, teacher_id?: int|string}>  $rows
     */
    public function syncSubjectTeacherAssignments(Subject $subject, array $rows): void
    {
        $subject->loadMissing('schoolClasses');
        $classIds = $subject->schoolClasses->pluck('id')->all();

        if ($classIds === []) {
            return;
        }

        $eligibleSectionIds = Section::withoutGlobalScopes()
            ->where('school_id', $subject->school_id)
            ->whereIn('class_id', $classIds)
            ->pluck('id')
            ->all();

        $syncedSectionIds = [];

        foreach ($rows as $row) {
            if (empty($row['section_id'])) {
                continue;
            }

            $sectionId = (int) $row['section_id'];

            if (! in_array($sectionId, $eligibleSectionIds, true)) {
                throw new \RuntimeException('One or more arms are not valid for this subject’s classes.');
            }

            $syncedSectionIds[] = $sectionId;

            $teacherId = ! empty($row['teacher_id']) ? (int) $row['teacher_id'] : null;

            if ($teacherId) {
                $teacherExists = Teacher::withoutGlobalScopes()
                    ->where('school_id', $subject->school_id)
                    ->where('id', $teacherId)
                    ->exists();

                if (! $teacherExists) {
                    throw new \RuntimeException('Selected teacher is not available for this school.');
                }
            }

            $exists = DB::table('section_subject')
                ->where('section_id', $sectionId)
                ->where('subject_id', $subject->id)
                ->exists();

            if ($exists) {
                DB::table('section_subject')
                    ->where('section_id', $sectionId)
                    ->where('subject_id', $subject->id)
                    ->update([
                        'teacher_id' => $teacherId,
                        'updated_at' => now(),
                    ]);
            } else {
                DB::table('section_subject')->insert([
                    'section_id' => $sectionId,
                    'subject_id' => $subject->id,
                    'teacher_id' => $teacherId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        DB::table('section_subject')
            ->where('subject_id', $subject->id)
            ->whereIn('section_id', $eligibleSectionIds)
            ->when(
                $syncedSectionIds !== [],
                fn ($q) => $q->whereNotIn('section_id', $syncedSectionIds)
            )
            ->delete();
    }

    public function sectionsForSubjectClasses(int $schoolId, array $classIds): Collection
    {
        if ($classIds === []) {
            return collect();
        }

        return Section::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->whereIn('class_id', $classIds)
            ->with('schoolClass')
            ->orderBy('name')
            ->get();
    }

    public function getTimetableForSection(int $sectionId, ?int $termId = null): Collection
    {
        $query = Timetable::withoutGlobalScopes()
            ->where('section_id', $sectionId)
            ->with(['subject', 'teacher.user', 'academicSession']);

        if ($termId) {
            $query->where('academic_term_id', $termId);
        }

        return $query->orderBy('day_of_week')->orderBy('period')->get();
    }

    public function generateTimetable(
        School $school,
        Section $section,
        ?int $academicTermId = null,
        ?int $academicSessionId = null,
        int $periodsPerDay = 6,
    ): Collection {
        $result = app(TimetableSchedulingService::class)->generateSmart(
            $school,
            $section,
            $academicTermId,
            $academicSessionId,
            true,
        );

        return $result['created'];
    }

    public function clearTimetable(Section $section, ?int $academicTermId = null): void
    {
        Timetable::withoutGlobalScopes()
            ->where('section_id', $section->id)
            ->when($academicTermId, fn ($q) => $q->where('academic_term_id', $academicTermId))
            ->delete();
    }

    public function bulkDelete(string $modelClass, int $schoolId, array $uuids): int
    {
        $model = app($modelClass);

        return $model::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->whereIn('uuid', $uuids)
            ->delete();
    }

    public function findByUuid(string $modelClass, string $uuid, int $schoolId): ?Model
    {
        return $modelClass::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('uuid', $uuid)
            ->first();
    }

    public function teachersForSchool(int $schoolId): Collection
    {
        return Teacher::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->with('user')
            ->orderBy('employee_id')
            ->get();
    }

    public function yearsForSchool(int $schoolId): Collection
    {
        return AcademicYear::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->orderByDesc('start_date')
            ->get();
    }

    public function departmentsForSchool(int $schoolId): Collection
    {
        return Department::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    public function classesForSchool(int $schoolId): Collection
    {
        return $this->orderedClassesForSchool($schoolId);
    }

    /**
     * Classes sorted by grade level (numeric value in name, then name).
     *
     * @return Collection<int, SchoolClass>
     */
    public function orderedClassesForSchool(int $schoolId): Collection
    {
        return SchoolClass::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->get()
            ->sortBy(fn (SchoolClass $class) => $this->classSortKey($class))
            ->values();
    }

    public function resolveAdjacentClassSection(Student $student, int $direction): ?Section
    {
        if (! in_array($direction, [-1, 1], true)) {
            return null;
        }

        $student->loadMissing('section.schoolClass');

        $currentClass = $student->section?->schoolClass;
        $currentSection = $student->section;

        if (! $currentClass || ! $currentSection) {
            return null;
        }

        $classes = $this->orderedClassesForSchool($student->school_id);
        $index = $classes->search(fn (SchoolClass $class) => $class->id === $currentClass->id);

        if ($index === false) {
            return null;
        }

        $targetIndex = $index + $direction;

        if ($targetIndex < 0 || $targetIndex >= $classes->count()) {
            return null;
        }

        $targetClass = $classes[$targetIndex];
        $school = School::query()->find($student->school_id);

        if (! $school) {
            return null;
        }

        $targetSection = Section::withoutGlobalScopes()
            ->where('school_id', $student->school_id)
            ->where('class_id', $targetClass->id)
            ->where('name', $currentSection->name)
            ->first();

        if (! $targetSection) {
            $targetSection = Section::withoutGlobalScopes()
                ->where('school_id', $student->school_id)
                ->where('class_id', $targetClass->id)
                ->orderBy('name')
                ->first();
        }

        if (! $targetSection) {
            $targetSection = $this->ensureDefaultSection($school, $targetClass);
        }

        return $targetSection;
    }

    /**
     * @return array{0: int, 1: string}
     */
    protected function classSortKey(SchoolClass $class): array
    {
        $level = $this->extractClassLevelNumber($class->name)
            ?? $this->extractClassLevelNumber($class->code);

        return [$level ?? PHP_INT_MAX, $class->name];
    }

    protected function extractClassLevelNumber(?string $value): ?int
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $value = trim($value);

        if (preg_match('/(\d+)\s*$/', $value, $matches)) {
            return (int) $matches[1];
        }

        if (preg_match_all('/\d+/', $value, $matches) && $matches[0] !== []) {
            return (int) end($matches[0]);
        }

        return null;
    }

    public function sectionsForSchool(int $schoolId, ?int $classId = null): Collection
    {
        $query = Section::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->with('schoolClass');

        if ($classId) {
            $query->where('class_id', $classId);
        }

        return $query->orderBy('name')->get();
    }

    protected function applySearch(Builder $query, array $filters, array $columns): void
    {
        if (empty($filters['search'])) {
            return;
        }

        $term = '%'.$filters['search'].'%';
        $query->where(function ($q) use ($columns, $term) {
            foreach ($columns as $column) {
                $q->orWhere($column, 'ilike', $term);
            }
        });
    }
}
