<?php

namespace App\Repositories;

use App\Enums\AdmissionStatus;
use App\Models\Admission;
use App\Repositories\Contracts\AdmissionRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class AdmissionRepository implements AdmissionRepositoryInterface
{
    public function paginateForSchool(int $schoolId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Admission::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->with(['schoolClass', 'student']);

        if (! empty($filters['search'])) {
            $term = '%'.$filters['search'].'%';
            $query->where(function ($q) use ($term) {
                $q->where('first_name', 'ilike', $term)
                    ->orWhere('last_name', 'ilike', $term)
                    ->orWhere('application_number', 'ilike', $term)
                    ->orWhere('email', 'ilike', $term);
            });
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->latest()->paginate($perPage);
    }

    public function pendingCount(int $schoolId): int
    {
        return Admission::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->whereIn('status', AdmissionStatus::pendingReview())
            ->count();
    }

    public function findByUuid(string $uuid): ?Admission
    {
        return Admission::withoutGlobalScopes()
            ->where('uuid', $uuid)
            ->with(['schoolClass', 'student', 'documents', 'comments.author', 'reviewer'])
            ->first();
    }

    public function create(array $data): Admission
    {
        return Admission::withoutGlobalScopes()->create($data);
    }

    public function findByApplicationNumber(int $schoolId, string $applicationNumber, string $email): ?Admission
    {
        return Admission::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('application_number', $applicationNumber)
            ->where('email', $email)
            ->with(['schoolClass', 'documents'])
            ->first();
    }

    public function recent(int $schoolId, int $limit = 5): Collection
    {
        return Admission::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->latest()
            ->limit($limit)
            ->get();
    }
}
