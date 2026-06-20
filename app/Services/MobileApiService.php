<?php

namespace App\Services;

use App\Enums\RoleName;
use App\Models\ParentModel;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;

class MobileApiService
{
    /** @return list<string> */
    public function mobileRoles(): array
    {
        return [
            RoleName::Student->value,
            RoleName::Parent->value,
            RoleName::Teacher->value,
            RoleName::Accountant->value,
        ];
    }

    public function hasMobileRole(User $user): bool
    {
        return $user->hasAnyRole($this->mobileRoles());
    }

    public function studentForUser(User $user): Student
    {
        $student = Student::withoutGlobalScopes()
            ->where('user_id', $user->id)
            ->where('school_id', $user->school_id)
            ->with(['section.schoolClass', 'school'])
            ->first();

        if (! $student) {
            throw ValidationException::withMessages([
                'student' => ['No student profile is linked to this account.'],
            ]);
        }

        return $student;
    }

    public function parentForUser(User $user): ParentModel
    {
        $parent = ParentModel::withoutGlobalScopes()
            ->where('user_id', $user->id)
            ->where('school_id', $user->school_id)
            ->with('user')
            ->first();

        if (! $parent) {
            throw ValidationException::withMessages([
                'parent' => ['No parent profile is linked to this account.'],
            ]);
        }

        return $parent;
    }

    public function teacherForUser(User $user): Teacher
    {
        $teacher = Teacher::withoutGlobalScopes()
            ->where('user_id', $user->id)
            ->where('school_id', $user->school_id)
            ->with('user')
            ->first();

        if (! $teacher) {
            throw ValidationException::withMessages([
                'teacher' => ['No teacher profile is linked to this account.'],
            ]);
        }

        return $teacher;
    }

    public function childForParent(ParentModel $parent, string $studentUuid): Student
    {
        $student = Student::withoutGlobalScopes()
            ->where('uuid', $studentUuid)
            ->where('parent_id', $parent->id)
            ->where('school_id', $parent->school_id)
            ->with(['section.schoolClass'])
            ->first();

        if (! $student) {
            throw (new ModelNotFoundException)->setModel(Student::class, [$studentUuid]);
        }

        return $student;
    }
}
