<?php

namespace App\Support;

class StudentFormCatalog
{
    public static function bloodGroups(): array
    {
        return config('blood_groups', []);
    }

    public static function religions(): array
    {
        return config('religions', []);
    }

    public static function countries(): array
    {
        return config('countries', ['Nigeria']);
    }
}
