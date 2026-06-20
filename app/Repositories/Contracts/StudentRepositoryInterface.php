<?php

namespace App\Repositories\Contracts;

use App\Models\Student;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface StudentRepositoryInterface
{
    public function paginateForSchool(int $schoolId, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function findByUuid(string $uuid): ?Student;

    public function create(array $data): Student;

    public function update(Student $student, array $data): Student;

    public function countByStatus(int $schoolId, string $status): int;

    public function sectionsForSchool(int $schoolId, ?array $sectionIds = null): Collection;

    public function countByStatusForSections(int $schoolId, string $status, ?array $sectionIds): int;
}
