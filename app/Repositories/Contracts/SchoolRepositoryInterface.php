<?php

namespace App\Repositories\Contracts;

use App\Models\School;
use Illuminate\Database\Eloquent\Collection;

interface SchoolRepositoryInterface
{
    public function all(): Collection;

    public function findByUuid(string $uuid): ?School;

    public function findBySlug(string $slug): ?School;

    public function create(array $data): School;

    public function update(School $school, array $data): School;
}
