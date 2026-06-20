<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            SchoolSeeder::class,
            SaaSPlanSeeder::class,
            AdminUserSeeder::class,
            SchoolSettingsSeeder::class,
            StudentSeeder::class,
            AdmissionSeeder::class,
            AcademicSeeder::class,
            FinanceSeeder::class,
            CbtSeeder::class,
            AttendanceSeeder::class,
            CommunicationSeeder::class,
            TimetableSeeder::class,
            HostelSeeder::class,
            ParentPortalSeeder::class,
            TeacherPortalSeeder::class,
        ]);
    }
}
