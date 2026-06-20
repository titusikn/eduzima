<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Enums\UserStatus;
use App\Models\School;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PerSchoolStaffSeeder extends Seeder
{
    /**
     * Ensure each school has at least one school-admin, teacher, and accountant.
     */
    public function run(): void
    {
        $roles = [
            RoleName::SchoolAdmin->value => [
                'prefix' => 'admin',
                'name' => 'School Admin',
            ],
            RoleName::Teacher->value => [
                'prefix' => 'teacher',
                'name' => 'School Teacher',
                'teacher_profile' => true,
            ],
            RoleName::Accountant->value => [
                'prefix' => 'accountant',
                'name' => 'School Accountant',
            ],
        ];

        foreach (School::query()->orderBy('name')->get() as $school) {
            $domain = str_replace('-', '', $school->slug).'.edu';

            foreach ($roles as $role => $config) {
                $exists = User::withoutGlobalScopes()
                    ->role($role)
                    ->where('school_id', $school->id)
                    ->exists();

                if ($exists) {
                    $this->verifyRoleUsers($school, $role);
                    $this->seedInfo("{$school->name}: {$role} already present — verified & skipped.");

                    continue;
                }

                $email = $this->uniqueEmail("{$config['prefix']}@{$domain}");

                $user = User::withoutGlobalScopes()->create([
                    'school_id' => $school->id,
                    'name' => "{$config['name']} ({$school->name})",
                    'email' => $email,
                    'password' => Hash::make('password'),
                    'status' => UserStatus::Active,
                    'email_verified_at' => now(),
                ]);

                $user->assignRole($role);

                if ($config['teacher_profile'] ?? false) {
                    Teacher::withoutGlobalScopes()->firstOrCreate(
                        ['school_id' => $school->id, 'user_id' => $user->id],
                        [
                            'employee_id' => 'TCH-'.$school->id.'-001',
                            'qualification' => 'B.Ed',
                            'joining_date' => now()->subYear()->toDateString(),
                        ]
                    );
                }

                $this->seedInfo("{$school->name}: created {$role} — {$email} / password");
            }
        }
    }

    protected function uniqueEmail(string $email): string
    {
        if (! User::withoutGlobalScopes()->where('email', $email)->exists()) {
            return $email;
        }

        [$local, $domain] = explode('@', $email, 2);
        $suffix = 2;

        do {
            $candidate = "{$local}{$suffix}@{$domain}";
            $suffix++;
        } while (User::withoutGlobalScopes()->where('email', $candidate)->exists());

        return $candidate;
    }

    protected function verifyRoleUsers(School $school, string $role): void
    {
        User::withoutGlobalScopes()
            ->role($role)
            ->where('school_id', $school->id)
            ->whereNull('email_verified_at')
            ->each(fn (User $user) => $user->markEmailAsVerified());
    }

    protected function seedInfo(string $message): void
    {
        if ($this->command) {
            $this->command->info($message);
        }
    }
}
