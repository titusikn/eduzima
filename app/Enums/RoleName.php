<?php

namespace App\Enums;

enum RoleName: string
{
    case SuperAdmin = 'super-admin';
    case SchoolAdmin = 'school-admin';
    case Teacher = 'teacher';
    case Parent = 'parent';
    case Student = 'student';
    case Accountant = 'accountant';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::SchoolAdmin => 'School Admin',
            self::Teacher => 'Teacher',
            self::Parent => 'Parent',
            self::Student => 'Student',
            self::Accountant => 'Accountant',
        };
    }

    public function dashboardRoute(): string
    {
        return match ($this) {
            self::SuperAdmin => 'platform.dashboard',
            self::SchoolAdmin => 'admin.dashboard',
            self::Teacher => 'teacher.dashboard',
            self::Parent => 'parent.dashboard',
            self::Student => 'student.dashboard',
            self::Accountant => 'accountant.dashboard',
        };
    }
}
