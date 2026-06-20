<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'schools.view', 'schools.manage',
            'users.view', 'users.create', 'users.edit', 'users.delete', 'users.manage-roles',
            'students.view', 'students.create', 'students.edit', 'students.delete',
            'teachers.view', 'teachers.create', 'teachers.edit', 'teachers.delete',
            'parents.view', 'parents.create', 'parents.edit', 'parents.delete',
            'admissions.view', 'admissions.manage',
            'academic.view', 'academic.manage',
            'results.view', 'results.enter', 'results.manage', 'results.approve',
            'fees.view', 'fees.manage',
            'attendance.view', 'attendance.manage',
            'settings.manage', 'portal.manage',
            'reports.view',
            'cbt.view', 'cbt.manage', 'cbt.take',
            'communications.view', 'communications.manage',
            'billing.view', 'billing.manage',
            'hostel.view', 'hostel.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $rolePermissions = [
            RoleName::SuperAdmin->value => Permission::all()->pluck('name')->toArray(),
            RoleName::SchoolAdmin->value => [
                'users.view', 'users.create', 'users.edit', 'users.delete', 'users.manage-roles',
                'students.view', 'students.create', 'students.edit', 'students.delete',
                'teachers.view', 'teachers.create', 'teachers.edit', 'teachers.delete',
            'parents.view', 'parents.create', 'parents.edit', 'parents.delete',
                'admissions.view', 'admissions.manage',
                'academic.view', 'academic.manage',
            'results.view', 'results.enter', 'results.manage', 'results.approve',
                'fees.view', 'fees.manage', 'attendance.view', 'attendance.manage',
                'settings.manage', 'portal.manage', 'reports.view',
                'cbt.view', 'cbt.manage',
                'communications.view', 'communications.manage',
                'billing.view',
                'hostel.view', 'hostel.manage',
            ],
            RoleName::Teacher->value => ['students.view', 'academic.view', 'results.view', 'results.enter', 'attendance.view', 'attendance.manage', 'cbt.view', 'cbt.manage', 'communications.view'],
            RoleName::Parent->value => ['students.view', 'results.view', 'attendance.view', 'fees.view', 'communications.view'],
            RoleName::Student->value => ['results.view', 'cbt.take', 'academic.view', 'communications.view'],
            RoleName::Accountant->value => ['fees.view', 'fees.manage', 'reports.view'],
        ];

        foreach ($rolePermissions as $roleName => $perms) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $role->syncPermissions($perms);
        }
    }
}
