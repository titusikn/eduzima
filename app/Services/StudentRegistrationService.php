<?php

namespace App\Services;

use App\Enums\RoleName;
use App\Enums\StudentStatus;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class StudentRegistrationService
{
    public function __construct(
        protected SchoolSettingsService $settings,
        protected StudentService $students,
    ) {}

    public function register(array $data, int $schoolId): Student
    {
        $school = \App\Models\School::query()->findOrFail($schoolId);

        if (! $this->settings->isRegistrationOpen($school)) {
            throw new \RuntimeException('Student registration is currently closed.');
        }

        return DB::transaction(function () use ($data, $schoolId) {
            $user = null;

            if (! empty($data['create_account'])) {
                app(UserEmailService::class)->assertAvailable($data['email']);

                $plainPassword = $data['email'] ?? ($data['password'] ?? Str::random(12));
                $user = User::withoutGlobalScopes()->create([
                    'school_id' => $schoolId,
                    'name' => "{$data['first_name']} {$data['last_name']}",
                    'email' => app(UserEmailService::class)->normalize($data['email']),
                    'password' => Hash::make($plainPassword),
                    'status' => 'active',
                ]);
                $user->assignRole(RoleName::Student->value);
            }

            return Student::withoutGlobalScopes()->create([
                'school_id' => $schoolId,
                'user_id' => $user?->id,
                'section_id' => $data['section_id'] ?? null,
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'gender' => $data['gender'] ?? null,
                'address' => $data['address'] ?? null,
                'admission_number' => null,
                'status' => StudentStatus::PendingApproval,
                'registration_source' => 'public',
            ]);
        });
    }
}
