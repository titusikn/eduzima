<?php

namespace App\Services;

use App\Enums\RoleName;
use App\Enums\UserStatus;
use App\Models\School;
use App\Models\Section;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class TeacherService
{
    public function __construct(
        protected UserManagementService $users,
        protected AcademicService $academic,
        protected UserEmailService $userEmail,
    ) {}

    public function paginate(int $schoolId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Teacher::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->with(['user']);

        if (! empty($filters['search'])) {
            $term = '%'.$filters['search'].'%';
            $query->where(function ($q) use ($term) {
                $q->where('employee_id', 'ilike', $term)
                    ->orWhere('qualification', 'ilike', $term)
                    ->orWhereHas('user', fn ($uq) => $uq
                        ->where('name', 'ilike', $term)
                        ->orWhere('email', 'ilike', $term));
            });
        }

        return $query->latest()->paginate($perPage);
    }

    public function findByUuid(string $uuid, int $schoolId): ?Teacher
    {
        return Teacher::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->where('uuid', $uuid)
            ->with(['user'])
            ->first();
    }

    public function create(School $school, array $data, User $creator): Teacher
    {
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

            $user->assignRole(RoleName::Teacher->value);

            if ($data['send_verification'] ?? true) {
                $user->sendEmailVerificationNotification();
            }

            $teacher = Teacher::withoutGlobalScopes()->create([
                'school_id' => $school->id,
                'user_id' => $user->id,
                'employee_id' => $data['employee_id'] ?? null,
                'qualification' => $data['qualification'] ?? null,
                'joining_date' => $data['joining_date'] ?? null,
                'salary' => $data['salary'] ?? null,
            ]);

            activity()
                ->causedBy($creator)
                ->performedOn($teacher)
                ->log('Teacher created');

            return $teacher->load('user');
        });
    }

    public function update(Teacher $teacher, array $data, User $updater): Teacher
    {
        return DB::transaction(function () use ($teacher, $data, $updater) {
            $currentUser = $teacher->user;
            abort_unless($currentUser, 422, 'Teacher login account is missing.');

            $this->userEmail->assertAvailable($data['email'], $currentUser->id);

            $user = $this->resolveDedicatedTeacherUser($teacher, $currentUser, $data);

            $user->update([
                'school_id' => $teacher->school_id,
                'name' => $data['name'],
                'email' => $this->userEmail->normalize($data['email']),
                'phone' => $data['phone'] ?? null,
                'status' => $data['status'] ?? $user->status,
            ]);

            if (! empty($data['password'])) {
                $user->update(['password' => Hash::make($data['password'])]);
            }

            if (! $user->hasRole(RoleName::Teacher->value)) {
                $user->assignRole(RoleName::Teacher->value);
            }

            $teacher->update([
                'employee_id' => $data['employee_id'] ?? null,
                'qualification' => $data['qualification'] ?? null,
                'joining_date' => $data['joining_date'] ?? null,
                'salary' => $data['salary'] ?? null,
            ]);

            activity()
                ->causedBy($updater)
                ->performedOn($teacher)
                ->log('Teacher updated');

            return $teacher->fresh(['user']);
        });
    }

    protected function resolveDedicatedTeacherUser(Teacher $teacher, User $currentUser, array $data): User
    {
        $sharedAcrossSchools = Teacher::withoutGlobalScopes()
            ->where('user_id', $currentUser->id)
            ->where('id', '!=', $teacher->id)
            ->exists();

        $schoolMismatch = $currentUser->school_id !== null
            && (int) $currentUser->school_id !== (int) $teacher->school_id;

        if (! $sharedAcrossSchools && ! $schoolMismatch) {
            return $currentUser;
        }

        $user = User::withoutGlobalScopes()->create([
            'school_id' => $teacher->school_id,
            'name' => $data['name'],
            'email' => $this->userEmail->normalize($data['email']),
            'password' => ! empty($data['password'])
                ? Hash::make($data['password'])
                : $currentUser->password,
            'phone' => $data['phone'] ?? null,
            'status' => $data['status'] ?? $currentUser->status,
            'email_verified_at' => $currentUser->email_verified_at,
        ]);

        $user->assignRole(RoleName::Teacher->value);
        $teacher->forceFill(['user_id' => $user->id])->save();

        return $user;
    }

    /**
     * @param  array<int, array{section_id?: int|string, subject_id?: int|string}>  $subjectRows
     * @param  list<int>  $classTeacherSectionIds
     */
    public function syncAssignments(Teacher $teacher, array $subjectRows, array $classTeacherSectionIds): void
    {
        DB::transaction(function () use ($teacher, $subjectRows, $classTeacherSectionIds) {
            DB::table('section_subject')
                ->where('teacher_id', $teacher->id)
                ->update(['teacher_id' => null]);

            foreach ($subjectRows as $row) {
                $sectionId = (int) ($row['section_id'] ?? 0);
                $subjectId = (int) ($row['subject_id'] ?? 0);

                if (! $sectionId || ! $subjectId) {
                    continue;
                }

                $section = Section::withoutGlobalScopes()
                    ->where('school_id', $teacher->school_id)
                    ->where('id', $sectionId)
                    ->first();

                if (! $section) {
                    continue;
                }

                $allowed = $this->academic->subjectsForClass($teacher->school_id, $section->class_id)
                    ->pluck('id')
                    ->contains($subjectId);

                if (! $allowed) {
                    throw ValidationException::withMessages([
                        'subject_assignment_rows' => ['One or more subjects are not offered for the selected class.'],
                    ]);
                }

                $exists = DB::table('section_subject')
                    ->where('section_id', $sectionId)
                    ->where('subject_id', $subjectId)
                    ->exists();

                if ($exists) {
                    DB::table('section_subject')
                        ->where('section_id', $sectionId)
                        ->where('subject_id', $subjectId)
                        ->update(['teacher_id' => $teacher->id, 'updated_at' => now()]);
                } else {
                    DB::table('section_subject')->insert([
                        'section_id' => $sectionId,
                        'subject_id' => $subjectId,
                        'teacher_id' => $teacher->id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            Section::withoutGlobalScopes()
                ->where('school_id', $teacher->school_id)
                ->where('class_teacher_id', $teacher->id)
                ->update(['class_teacher_id' => null]);

            $validSectionIds = Section::withoutGlobalScopes()
                ->where('school_id', $teacher->school_id)
                ->whereIn('id', $classTeacherSectionIds)
                ->pluck('id');

            foreach ($validSectionIds as $sectionId) {
                Section::withoutGlobalScopes()
                    ->where('id', $sectionId)
                    ->update(['class_teacher_id' => $teacher->id]);
            }
        });
    }

    public function delete(Teacher $teacher, User $actor): void
    {
        DB::transaction(function () use ($teacher, $actor) {
            DB::table('section_subject')
                ->where('teacher_id', $teacher->id)
                ->update(['teacher_id' => null]);

            DB::table('sections')
                ->where('class_teacher_id', $teacher->id)
                ->update(['class_teacher_id' => null]);

            $user = $teacher->user;

            $teacher->delete();

            if ($user) {
                $user->delete();
            }

            activity()
                ->causedBy($actor)
                ->performedOn($teacher)
                ->log('Teacher deleted');
        });
    }
}
