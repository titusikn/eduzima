<?php

namespace App\Repositories;

use App\Enums\SettingGroup;
use App\Models\School;
use App\Models\Setting;
use App\Repositories\Contracts\SchoolSettingRepositoryInterface;
use Illuminate\Support\Collection;

class SchoolSettingRepository implements SchoolSettingRepositoryInterface
{
    public function getGroup(School $school, SettingGroup $group): array
    {
        return Setting::query()
            ->where('school_id', $school->id)
            ->where('group', $group->value)
            ->get()
            ->mapWithKeys(fn (Setting $s) => [$s->key => $s->getCastedValue()])
            ->all();
    }

    public function getAll(School $school): Collection
    {
        return Setting::query()
            ->where('school_id', $school->id)
            ->get()
            ->groupBy(fn (Setting $s) => $s->group->value);
    }

    public function setMany(School $school, SettingGroup $group, array $values): void
    {
        foreach ($values as $key => $value) {
            $type = $this->inferType($value);
            $stored = is_array($value) ? json_encode($value) : (string) $value;

            Setting::query()->updateOrCreate(
                ['school_id' => $school->id, 'key' => $key],
                ['group' => $group->value, 'value' => $stored, 'type' => $type]
            );
        }
    }

    protected function inferType(mixed $value): string
    {
        return match (true) {
            is_bool($value) => 'boolean',
            is_int($value) => 'integer',
            is_float($value) => 'float',
            is_array($value) => 'json',
            default => 'string',
        };
    }
}
