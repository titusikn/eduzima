<?php

namespace App\Services;

use App\Enums\ParentRelation;
use App\Enums\RoleName;
use App\Enums\UserStatus;
use App\Models\ParentModel;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ParentManagementService
{
    public function __construct(
        protected PlanLimitService $planLimits,
        protected UserEmailService $userEmail,
    ) {}

    public function paginate(int $schoolId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = ParentModel::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->with(['user', 'students.section.schoolClass']);

        if (! empty($filters['search'])) {
            $term = '%'.$filters['search'].'%';
            $query->where(function ($q) use ($term) {
                $q->where('occupation', 'ilike', $term)
                    ->orWhere('relation', 'ilike', $term)
                    ->orWhereHas('user', fn ($uq) => $uq
                        ->where('name', 'ilike', $term)
                        ->orWhere('email', 'ilike', $term)
                        ->orWhere('phone', 'ilike', $term))
                    ->orWhereHas('students', fn ($sq) => $sq
                        ->where('first_name', 'ilike', $term)
                        ->orWhere('last_name', 'ilike', $term));
            });
        }

        return $query->latest()->paginate($perPage);
    }

    public function findByUuid(string $uuid, int $schoolId): ?ParentModel
    {
        return ParentModel::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('uuid', $uuid)
            ->with(['user', 'students.section.schoolClass'])
            ->first();
    }

    public function create(School $school, array $data, User $creator): ParentModel
    {
        $this->planLimits->assertCanAdd($school, 'parents');
        $this->userEmail->assertAvailable($data['email']);

        return DB::transaction(function () use ($school, $data, $creator) {
            $user = User::withoutGlobalScopes()->create([
                'school_id' => $school->id,
                'name' => $data['name'],
                'email' => $this->userEmail->normalize($data['email']),
                'password' => Hash::make($data['password']),
                'phone' => $data['phone'] ?? null,
                'status' => $data['status'] ?? UserStatus::Active,
            ]);

            $user->assignRole(RoleName::Parent->value);

            if ($data['send_verification'] ?? true) {
                $user->sendEmailVerificationNotification();
            }

            $parent = ParentModel::withoutGlobalScopes()->create([
                'school_id' => $school->id,
                'user_id' => $user->id,
                'occupation' => $data['occupation'] ?? null,
                'relation' => $data['relation'] ?? ParentRelation::Guardian->value,
            ]);

            if (! empty($data['student_ids'])) {
                $this->syncStudents($parent, $data['student_ids'], $school->id);
            }

            activity()
                ->causedBy($creator)
                ->performedOn($parent)
                ->log('Parent account created');

            return $parent->load(['user', 'students.section.schoolClass']);
        });
    }

    public function update(ParentModel $parent, array $data, User $updater): ParentModel
    {
        return DB::transaction(function () use ($parent, $data, $updater) {
            $currentUser = $parent->user;
            abort_unless($currentUser, 422, 'Parent login account is missing.');

            $this->userEmail->assertAvailable($data['email'], $currentUser->id);

            $user = $this->resolveDedicatedParentUser($parent, $currentUser, $data);

            $user->update([
                'school_id' => $parent->school_id,
                'name' => $data['name'],
                'email' => $this->userEmail->normalize($data['email']),
                'phone' => $data['phone'] ?? null,
                'status' => $data['status'] ?? $user->status,
            ]);

            if (! empty($data['password'])) {
                $user->update(['password' => Hash::make($data['password'])]);
            }

            if (! $user->hasRole(RoleName::Parent->value)) {
                $user->assignRole(RoleName::Parent->value);
            }

            $parent->update([
                'occupation' => $data['occupation'] ?? null,
                'relation' => $data['relation'] ?? $parent->relation,
            ]);

            if (array_key_exists('student_ids', $data)) {
                $this->syncStudents($parent, $data['student_ids'] ?? [], $parent->school_id);
            }

            activity()
                ->causedBy($updater)
                ->performedOn($parent)
                ->log('Parent account updated');

            return $parent->fresh(['user', 'students.section.schoolClass']);
        });
    }

    protected function resolveDedicatedParentUser(ParentModel $parent, User $currentUser, array $data): User
    {
        $sharedAcrossSchools = ParentModel::withoutGlobalScopes()
            ->where('user_id', $currentUser->id)
            ->where('id', '!=', $parent->id)
            ->exists();

        $schoolMismatch = $currentUser->school_id !== null
            && (int) $currentUser->school_id !== (int) $parent->school_id;

        if (! $sharedAcrossSchools && ! $schoolMismatch) {
            return $currentUser;
        }

        $user = User::withoutGlobalScopes()->create([
            'school_id' => $parent->school_id,
            'name' => $data['name'],
            'email' => $this->userEmail->normalize($data['email']),
            'password' => ! empty($data['password'])
                ? Hash::make($data['password'])
                : $currentUser->password,
            'phone' => $data['phone'] ?? null,
            'status' => $data['status'] ?? $currentUser->status,
            'email_verified_at' => $currentUser->email_verified_at,
        ]);

        $user->assignRole(RoleName::Parent->value);
        $parent->forceFill(['user_id' => $user->id])->save();

        return $user;
    }

    /**
     * @param  list<int>  $studentIds
     */
    public function syncStudents(ParentModel $parent, array $studentIds, int $schoolId): void
    {
        $studentIds = collect($studentIds)
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        $validIds = Student::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->whereIn('id', $studentIds)
            ->pluck('id')
            ->all();

        if (count($validIds) !== count($studentIds)) {
            throw ValidationException::withMessages([
                'student_ids' => ['One or more selected students are invalid for this school.'],
            ]);
        }

        Student::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('parent_id', $parent->id)
            ->whereNotIn('id', $validIds)
            ->update(['parent_id' => null]);

        if ($validIds !== []) {
            Student::withoutGlobalScopes()
                ->where('school_id', $schoolId)
                ->whereIn('id', $validIds)
                ->update(['parent_id' => $parent->id]);
        }
    }

    public function delete(ParentModel $parent, User $actor): void
    {
        DB::transaction(function () use ($parent, $actor) {
            Student::withoutGlobalScopes()
                ->where('parent_id', $parent->id)
                ->update(['parent_id' => null]);

            $user = $parent->user;

            $parent->delete();

            if ($user) {
                $user->delete();
            }

            activity()
                ->causedBy($actor)
                ->performedOn($parent)
                ->log('Parent account deleted');
        });
    }
}
