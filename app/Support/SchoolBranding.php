<?php

namespace App\Support;

use App\Models\School;

class SchoolBranding
{
    public static function resolve(): ?School
    {
        if (app()->bound('currentSchool')) {
            $school = app('currentSchool');

            return $school instanceof School ? $school : null;
        }

        $user = auth()->user();

        if ($user?->school_id) {
            return School::query()->find($user->school_id);
        }

        if ($user?->isSuperAdmin()) {
            if (session('branding_school_id')) {
                return School::query()->find(session('branding_school_id'));
            }

            return School::query()->orderBy('name')->first();
        }

        return null;
    }
}
