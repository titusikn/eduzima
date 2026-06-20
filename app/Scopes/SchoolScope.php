<?php

namespace App\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class SchoolScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (! app()->bound('currentSchool')) {
            return;
        }

        $school = app('currentSchool');

        if ($school) {
            $builder->where($model->getTable().'.school_id', $school->id);
        }
    }
}
