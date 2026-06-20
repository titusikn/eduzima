<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class PortalSeedBulkCommand extends Command
{
    protected $signature = 'portal:seed-bulk';

    protected $description = 'Seed large realistic portal dataset (exams, questions, students, groups, community)';

    public function handle(): int
    {
        $this->info('Seeding bulk CBT portal dataset…');

        Artisan::call('db:seed', ['--class' => 'PortalBulkDataSeeder', '--force' => true]);
        $this->output->write(Artisan::output());

        return self::SUCCESS;
    }
}
