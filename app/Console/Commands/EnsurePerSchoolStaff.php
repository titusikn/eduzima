<?php

namespace App\Console\Commands;

use Database\Seeders\PerSchoolStaffSeeder;
use Illuminate\Console\Command;

class EnsurePerSchoolStaff extends Command
{
    protected $signature = 'school:ensure-staff';

    protected $description = 'Create school-admin, teacher, and accountant users for schools missing them';

    public function handle(): int
    {
        $this->call('db:seed', ['--class' => PerSchoolStaffSeeder::class, '--force' => true]);

        return self::SUCCESS;
    }
}
