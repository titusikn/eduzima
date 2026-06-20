<?php

namespace App\Repositories;

use App\Models\School;
use App\Repositories\Contracts\SchoolRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class SchoolRepository implements SchoolRepositoryInterface
{
    public function all(): Collection
    {
        return School::query()->orderBy('name')->get();
    }

    public function findByUuid(string $uuid): ?School
    {
        return School::query()->where('uuid', $uuid)->first();
    }

    public function findBySlug(string $slug): ?School
    {
        return School::query()->where('slug', $slug)->first();
    }

    public function create(array $data): School
    {
        return School::query()->create($data);
    }

    public function update(School $school, array $data): School
    {
        $school->update($data);

        return $school->fresh();
    }
}
