<?php

namespace App\Support;

use App\Models\ResultBatch;

class ResultRoutes
{
    public static function prefix(): string
    {
        return request()->routeIs('teacher.*') ? 'teacher' : 'admin';
    }

    public static function route(string $suffix, mixed ...$parameters): string
    {
        return route(static::prefix().'.results.'.$suffix, $parameters);
    }

    public static function scores(ResultBatch $batch): string
    {
        return static::route('scores', $batch);
    }

    public static function review(ResultBatch $batch): string
    {
        return static::route('review', $batch);
    }

    public static function broadsheet(ResultBatch $batch): string
    {
        return static::route('broadsheet', $batch);
    }

    public static function analytics(ResultBatch $batch): string
    {
        return static::route('analytics', $batch);
    }
}
