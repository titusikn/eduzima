<?php

namespace App\Support;

use App\Models\School;
use App\Models\User;

class SchoolContext
{
    public static function primaryDemoSchool(): ?School
    {
        return School::query()->where('slug', 'demo-academy')->first();
    }

    public static function resolveForUser(?User $user = null): ?School
    {
        $user ??= auth()->user();

        if (! $user) {
            return null;
        }

        if ($user->school_id) {
            return $user->school ?? School::query()->find($user->school_id);
        }

        if ($user->isSuperAdmin()) {
            if (session('branding_school_id')) {
                return School::query()->find(session('branding_school_id'));
            }

            return static::primaryDemoSchool()
                ?? School::query()->orderBy('name')->first();
        }

        return null;
    }
}
