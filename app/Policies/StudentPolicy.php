<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;
use App\Services\TeacherAssignmentService;

class StudentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('students.view');
    }

    public function view(User $user, Student $student): bool
    {
        if (! $user->can('students.view')) {
            return false;
        }

        if (! $user->isSuperAdmin() && $user->school_id !== $student->school_id) {
            return false;
        }

        return $this->teacherCanAccessStudent($user, $student);
    }

    public function create(User $user): bool
    {
        return $user->can('students.create');
    }

    public function update(User $user, Student $student): bool
    {
        if (! $user->can('students.edit')) {
            return false;
        }

        if (! $user->isSuperAdmin() && $user->school_id !== $student->school_id) {
            return false;
        }

        return $this->teacherCanAccessStudent($user, $student);
    }

    public function delete(User $user, Student $student): bool
    {
        if (! $user->can('students.delete')) {
            return false;
        }

        if ($user->hasRole('teacher')) {
            return false;
        }

        return $user->isSuperAdmin() || $user->school_id === $student->school_id;
    }

    public function promoteDemote(User $user, Student $student): bool
    {
        if (! $user->can('students.view')) {
            return false;
        }

        if (! $user->isSuperAdmin() && $user->school_id !== $student->school_id) {
            return false;
        }

        if ($user->hasRole('teacher')) {
            return app(TeacherAssignmentService::class)->isClassTeacherOfStudent($user, $student);
        }

        return $user->can('students.edit');
    }

    protected function teacherCanAccessStudent(User $user, Student $student): bool
    {
        if (! $user->hasRole('teacher')) {
            return true;
        }

        $sectionIds = app(TeacherAssignmentService::class)->classTeacherSectionIdsForUser($user);

        if ($sectionIds === null || $sectionIds === []) {
            return false;
        }

        return $student->section_id && in_array($student->section_id, $sectionIds, true);
    }
}
