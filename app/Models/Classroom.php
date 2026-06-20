<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Classroom extends BaseModel
{
    use BelongsToSchool, HasUuid;

    protected $fillable = ['name', 'code', 'capacity', 'building', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function timetables(): HasMany
    {
        return $this->hasMany(Timetable::class);
    }
}
