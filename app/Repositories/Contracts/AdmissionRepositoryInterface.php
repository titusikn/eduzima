<?php

namespace App\Repositories\Contracts;

use App\Models\Admission;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface AdmissionRepositoryInterface
{
    public function paginateForSchool(int $schoolId, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function pendingCount(int $schoolId): int;

    public function create(array $data): Admission;

    public function findByUuid(string $uuid): ?Admission;

    public function findByApplicationNumber(int $schoolId, string $applicationNumber, string $email): ?Admission;

    public function recent(int $schoolId, int $limit = 5): Collection;
}
