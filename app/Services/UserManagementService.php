<?php

namespace App\Services;

use App\Enums\RoleName;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class UserManagementService
{
    public function __construct(
        protected UserEmailService $userEmail,
    ) {}

    public function create(array $data, User $creator): User
    {
        $this->userEmail->assertAvailable($data['email']);

        $schoolId = $creator->isSuperAdmin()
            ? ($data['school_id'] ?? null)
            : $creator->school_id;

        $this->assertSchoolForRoles($data['roles'] ?? [], $schoolId);

        return DB::transaction(function () use ($data, $creator, $schoolId) {
            $user = User::withoutGlobalScopes()->create([
                'school_id' => $schoolId,
                'name' => $data['name'],
                'email' => $this->userEmail->normalize($data['email']),
                'password' => Hash::make($data['password']),
                'phone' => $data['phone'] ?? null,
                'status' => $data['status'] ?? UserStatus::Active,
            ]);

            $this->syncRoles($user, $data['roles'] ?? [], $creator);

            if ($data['send_verification'] ?? true) {
                $user->sendEmailVerificationNotification();
            }

            activity()
                ->causedBy($creator)
                ->performedOn($user)
                ->withProperties(['roles' => $data['roles'] ?? []])
                ->log('User created');

            return $user;
        });
    }

    public function update(User $user, array $data, User $updater): User
    {
        $this->userEmail->assertAvailable($data['email'], $user->id);

        $schoolId = $updater->isSuperAdmin() ? ($data['school_id'] ?? $user->school_id) : $user->school_id;

        if (isset($data['roles'])) {
            $this->assertSchoolForRoles($data['roles'], $schoolId);
        }

        return DB::transaction(function () use ($user, $data, $updater, $schoolId) {
            $user->update([
                'name' => $data['name'],
                'email' => $this->userEmail->normalize($data['email']),
                'phone' => $data['phone'] ?? null,
                'status' => $data['status'] ?? $user->status,
                'school_id' => $schoolId,
            ]);

            if (! empty($data['password'])) {
                $user->update(['password' => Hash::make($data['password'])]);
            }

            if (isset($data['roles'])) {
                $this->syncRoles($user, $data['roles'], $updater);
            }

            activity()
                ->causedBy($updater)
                ->performedOn($user)
                ->log('User updated');

            return $user->fresh();
        });
    }

    public function syncRoles(User $user, array $roles, User $actor): void
    {
        $allowed = collect($roles)->filter(function ($role) use ($actor) {
            if ($role === RoleName::SuperAdmin->value && ! $actor->isSuperAdmin()) {
                return false;
            }

            return RoleName::tryFrom($role) !== null;
        })->values()->all();

        $user->syncRoles($allowed);
    }

    /**
     * @param  list<string>  $roles
     */
    protected function assertSchoolForRoles(array $roles, ?int $schoolId): void
    {
        $tenantRoles = [
            RoleName::SchoolAdmin->value,
            RoleName::Teacher->value,
            RoleName::Accountant->value,
            RoleName::Parent->value,
            RoleName::Student->value,
        ];

        $needsSchool = collect($roles)->contains(fn (string $role) => in_array($role, $tenantRoles, true));

        if ($needsSchool && ! $schoolId) {
            throw ValidationException::withMessages([
                'school_id' => ['Select a school for this user. Staff and student accounts must belong to one school.'],
            ]);
        }
    }
}
