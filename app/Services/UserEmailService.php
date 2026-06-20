<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Validation\ValidationException;

class UserEmailService
{
    public function normalize(string $email): string
    {
        return strtolower(trim($email));
    }

    public function isAvailable(string $email, ?int $ignoreUserId = null): bool
    {
        $query = User::withoutGlobalScopes()
            ->whereRaw('LOWER(email) = ?', [$this->normalize($email)]);

        if ($ignoreUserId) {
            $query->where('id', '!=', $ignoreUserId);
        }

        return ! $query->exists();
    }

    public function assertAvailable(string $email, ?int $ignoreUserId = null, string $field = 'email'): void
    {
        if ($this->isAvailable($email, $ignoreUserId)) {
            return;
        }

        throw ValidationException::withMessages([
            $field => ['This email address is already registered. Each account must have a unique email across the platform.'],
        ]);
    }

    public function findForSchool(string $email, int $schoolId): ?User
    {
        return User::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->whereRaw('LOWER(email) = ?', [$this->normalize($email)])
            ->first();
    }

    public function assertBelongsToSchool(User $user, int $schoolId, string $field = 'email'): void
    {
        if ($user->school_id === null) {
            return;
        }

        if ((int) $user->school_id === (int) $schoolId) {
            return;
        }

        throw ValidationException::withMessages([
            $field => ['This email is linked to another school. Use a different email address for this school.'],
        ]);
    }
}
