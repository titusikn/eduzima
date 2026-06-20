<?php

namespace App\Portal\Services;

use App\Portal\Enums\PortalUserRole;
use App\Portal\Enums\PortalUserStatus;
use App\Portal\Models\PortalUser;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\LazyCollection;
use Illuminate\Validation\ValidationException;

class PortalUserManagementService
{
    /**
     * @param  array{search?: string, role?: string, status?: string}  $filters
     */
    public function filteredQuery(array $filters = []): Builder
    {
        $query = PortalUser::query()->orderByDesc('created_at');

        if (! empty($filters['search'])) {
            $term = '%'.$filters['search'].'%';
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('phone', 'like', $term);
            });
        }

        if (! empty($filters['role'])) {
            $query->where('role', $filters['role']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query;
    }

    /**
     * @param  array{search?: string, role?: string, status?: string}  $filters
     */
    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->filteredQuery($filters)->paginate($perPage);
    }

    /**
     * Memory-safe cursor over filtered users for exports.
     *
     * @param  array{search?: string, role?: string, status?: string}  $filters
     */
    public function exportCursor(array $filters = []): LazyCollection
    {
        return $this->filteredQuery($filters)->lazy(500);
    }

    public function save(PortalUser $actor, array $data, ?PortalUser $existing = null): PortalUser
    {
        $isNew = $existing === null;
        $targetRole = PortalUserRole::from($data['role'] ?? PortalUserRole::Student->value);

        $this->assertCanAssignRole($actor, $targetRole, $existing);

        if ($existing && $existing->role === PortalUserRole::SuperAdmin && $actor->role !== PortalUserRole::SuperAdmin) {
            throw ValidationException::withMessages(['role' => 'Only a Super Admin can modify Super Admin accounts.']);
        }

        if ($targetRole === PortalUserRole::StudentSupport && $actor->role !== PortalUserRole::SuperAdmin) {
            throw ValidationException::withMessages(['role' => 'Only a Super Admin can assign the Student Support role.']);
        }

        if ($existing && $existing->role === PortalUserRole::StudentSupport && $actor->role !== PortalUserRole::SuperAdmin) {
            throw ValidationException::withMessages(['role' => 'Only a Super Admin can modify Student Support accounts.']);
        }

        $payload = [
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'role' => $targetRole,
            'status' => PortalUserStatus::from($data['status'] ?? PortalUserStatus::Active->value),
            'target_exam' => $data['target_exam'] ?? null,
            'institution_interest' => $data['institution_interest'] ?? null,
        ];

        if (! empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        if ($payload['status'] === PortalUserStatus::Suspended) {
            $payload['suspended_at'] = now();
            $payload['suspension_reason'] = $data['suspension_reason'] ?? 'Suspended by administrator';
        } else {
            $payload['suspended_at'] = null;
            $payload['suspension_reason'] = null;
        }

        if ($isNew) {
            if (empty($data['password'])) {
                throw ValidationException::withMessages(['password' => 'Password is required for new users.']);
            }

            $payload['password'] = Hash::make($data['password']);
            $payload['email_verified_at'] = now();

            return PortalUser::create($payload);
        }

        $existing->update($payload);

        return $existing->fresh();
    }

    public function updateProfile(PortalUser $user, array $data): PortalUser
    {
        $payload = [
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
        ];

        if ($user->role === PortalUserRole::Student) {
            $payload['target_exam'] = $data['target_exam'] ?? $user->target_exam;
            $payload['institution_interest'] = $data['institution_interest'] ?? null;
        }

        if (! empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        $user->update($payload);

        return $user->fresh();
    }

    public function delete(PortalUser $actor, PortalUser $target): void
    {
        if ($actor->id === $target->id) {
            throw ValidationException::withMessages(['user' => 'You cannot delete your own account.']);
        }

        if ($target->role === PortalUserRole::SuperAdmin && $actor->role !== PortalUserRole::SuperAdmin) {
            throw ValidationException::withMessages(['user' => 'Cannot delete a Super Admin account.']);
        }

        if ($target->role === PortalUserRole::StudentSupport && $actor->role !== PortalUserRole::SuperAdmin) {
            throw ValidationException::withMessages(['user' => 'Only a Super Admin can remove Student Support accounts.']);
        }

        $target->delete();
    }

    /** @return list<PortalUserRole> */
    public function assignableRoles(PortalUser $actor): array
    {
        if ($actor->role === PortalUserRole::SuperAdmin) {
            return PortalUserRole::cases();
        }

        return [PortalUserRole::Student];
    }

    protected function assertCanAssignRole(PortalUser $actor, PortalUserRole $role, ?PortalUser $existing): void
    {
        $allowed = array_map(fn (PortalUserRole $r) => $r->value, $this->assignableRoles($actor));

        if (! in_array($role->value, $allowed, true)) {
            throw ValidationException::withMessages(['role' => 'You are not allowed to assign this role.']);
        }

        if ($existing && $existing->role === PortalUserRole::SuperAdmin && $role !== PortalUserRole::SuperAdmin) {
            throw ValidationException::withMessages(['role' => 'Cannot change Super Admin role.']);
        }

        if ($role === PortalUserRole::StudentSupport && $actor->role !== PortalUserRole::SuperAdmin) {
            throw ValidationException::withMessages(['role' => 'Only a Super Admin can assign the Student Support role.']);
        }

        if ($existing && $existing->role === PortalUserRole::StudentSupport && $role !== PortalUserRole::StudentSupport && $actor->role !== PortalUserRole::SuperAdmin) {
            throw ValidationException::withMessages(['role' => 'Only a Super Admin can change Student Support role.']);
        }
    }
}
