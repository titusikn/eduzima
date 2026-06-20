<?php

namespace App\Repositories;

use App\Enums\StudentStatus;
use App\Models\Section;
use App\Models\Student;
use App\Repositories\Contracts\StudentRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class StudentRepository implements StudentRepositoryInterface
{
    public function paginateForSchool(int $schoolId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Student::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->with(['section.schoolClass', 'parent.user']);

        $status = $filters['status'] ?? '';

        if ($status === StudentStatus::Archived->value) {
            $query->onlyTrashed()->where('status', StudentStatus::Archived);
        } elseif ($status !== '') {
            $query->whereNull('deleted_at')->where('status', $status);
        } else {
            // All statuses: include active records and soft-deleted archived students
            $query->withTrashed();
        }

        if (! empty($filters['search'])) {
            $term = '%'.$filters['search'].'%';
            $query->where(function ($q) use ($term) {
                $q->where('first_name', 'ilike', $term)
                    ->orWhere('other_name', 'ilike', $term)
                    ->orWhere('last_name', 'ilike', $term)
                    ->orWhere('email', 'ilike', $term)
                    ->orWhere('admission_number', 'ilike', $term)
                    ->orWhere('roll_number', 'ilike', $term);
            });
        }

        if (! empty($filters['section_id'])) {
            $query->where('section_id', $filters['section_id']);
        }

        if (! empty($filters['class_id'])) {
            $query->whereHas('section', fn ($q) => $q->where('class_id', $filters['class_id']));
        }

        if (! empty($filters['gender'])) {
            $query->where('gender', $filters['gender']);
        }

        if (array_key_exists('teacher_section_ids', $filters) && $filters['teacher_section_ids'] !== null) {
            $ids = $filters['teacher_section_ids'];
            if ($ids === []) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('section_id', $ids);
            }
        }

        return $query->latest()->paginate($perPage);
    }

    public function findByUuid(string $uuid): ?Student
    {
        return Student::withoutGlobalScopes()
            ->withTrashed()
            ->where('uuid', $uuid)
            ->with([
                'section.schoolClass',
                'parent.user',
                'emergencyContacts',
                'documents.uploader',
                'promotions.fromSection.schoolClass',
                'promotions.toSection.schoolClass',
                'user',
                'admission',
            ])
            ->first();
    }

    public function create(array $data): Student
    {
        return Student::withoutGlobalScopes()->create($data);
    }

    public function update(Student $student, array $data): Student
    {
        $student->update($data);

        return $student->fresh();
    }

    public function countByStatus(int $schoolId, string $status): int
    {
        return $this->countByStatusForSections($schoolId, $status, null);
    }

    public function countByStatusForSections(int $schoolId, string $status, ?array $sectionIds): int
    {
        $query = Student::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('status', $status);

        if ($status === StudentStatus::Archived->value) {
            $query->onlyTrashed();
        } else {
            $query->whereNull('deleted_at');
        }

        if ($sectionIds !== null) {
            if ($sectionIds === []) {
                return 0;
            }

            $query->whereIn('section_id', $sectionIds);
        }

        return $query->count();
    }

    public function sectionsForSchool(int $schoolId, ?array $sectionIds = null): Collection
    {
        $query = Section::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->with('schoolClass');

        if ($sectionIds !== null) {
            if ($sectionIds === []) {
                return new Collection;
            }

            $query->whereIn('id', $sectionIds);
        }

        return $query
            ->get()
            ->sortBy(fn (Section $section) => sprintf(
                '%s|%s',
                $section->schoolClass?->name ?? '',
                $section->name,
            ))
            ->values();
    }
}
