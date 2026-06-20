<?php

namespace App\Repositories\Contracts;

use App\Enums\SettingGroup;
use App\Models\School;
use Illuminate\Support\Collection;

interface SchoolSettingRepositoryInterface
{
    public function getGroup(School $school, SettingGroup $group): array;

    public function getAll(School $school): Collection;

    public function setMany(School $school, SettingGroup $group, array $values): void;
}
