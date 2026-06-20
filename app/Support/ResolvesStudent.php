<?php

namespace App\Support;

use App\Models\Student;

trait ResolvesStudent
{
    protected function currentStudent(): ?Student
    {
        return Student::withoutGlobalScopes()
            ->where('user_id', auth()->id())
            ->first();
    }
}
