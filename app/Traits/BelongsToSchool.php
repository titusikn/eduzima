<?php

namespace App\Traits;

use App\Models\School;
use App\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToSchool
{
    public static function bootBelongsToSchool(): void
    {
        static::addGlobalScope(new SchoolScope);

        static::creating(function ($model): void {
            if (! empty($model->school_id)) {
                return;
            }

            if (app()->bound('currentSchool')) {
                $model->school_id = app('currentSchool')->id;

                return;
            }

            $schoolId = auth()->user()?->school_id;

            if ($schoolId) {
                $model->school_id = $schoolId;
            }
        });
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
