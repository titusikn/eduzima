<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Enums\UserStatus;
use App\Models\User;
use Database\Seeders\Support\ResolvesDemoSchool;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    use ResolvesDemoSchool;

    public function run(): void
    {
        $school = $this->resolveSchool();
        $emailDomain = $school
            ? str_replace('-', '', $school->slug).'.edu'
            : 'schoolsaas.test';

        $users = [
            [
                'email' => 'super@schoolsaas.test',
                'name' => 'Super Admin',
                'school_id' => null,
                'role' => RoleName::SuperAdmin->value,
            ],
            [
                'email' => "admin@{$emailDomain}",
                'name' => 'School Admin',
                'school_id' => $school?->id,
                'role' => RoleName::SchoolAdmin->value,
            ],
            [
                'email' => "teacher@{$emailDomain}",
                'name' => 'John Teacher',
                'school_id' => $school?->id,
                'role' => RoleName::Teacher->value,
            ],
            [
                'email' => "parent@{$emailDomain}",
                'name' => 'Mary Parent',
                'school_id' => $school?->id,
                'role' => RoleName::Parent->value,
            ],
            [
                'email' => "student@{$emailDomain}",
                'name' => 'Alex Student',
                'school_id' => $school?->id,
                'role' => RoleName::Student->value,
            ],
            [
                'email' => "accountant@{$emailDomain}",
                'name' => 'Jane Accountant',
                'school_id' => $school?->id,
                'role' => RoleName::Accountant->value,
            ],
        ];

        foreach ($users as $data) {
            $user = User::withoutGlobalScopes()->firstOrCreate(
                ['email' => $data['email']],
                [
                    'school_id' => $data['school_id'],
                    'name' => $data['name'],
                    'password' => Hash::make('password'),
                    'status' => UserStatus::Active,
                    'email_verified_at' => now(),
                ]
            );

            $user->forceFill([
                'school_id' => $data['school_id'],
                'email_verified_at' => now(),
            ])->save();
            $user->syncRoles([$data['role']]);
        }
    }
}
