<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class PortalMigrateCommand extends Command
{
    protected $signature = 'portal:migrate {--fresh : Drop all portal tables and re-run migrations} {--seed : Seed portal data after migrate} {--bulk : Also run bulk realistic dataset seeder}';

    protected $description = 'Run migrations on the isolated CBT Learning Portal database';

    public function handle(): int
    {
        $connection = config('cbt_portal.database_connection', 'cbt_portal');

        $this->info("CBT Learning Portal — migrating database [{$connection}]");

        try {
            DB::connection($connection)->getPdo();
        } catch (\Throwable $e) {
            $this->error('Cannot connect to portal database: '.$e->getMessage());
            $this->line('Create the PostgreSQL database and set CBT_PORTAL_DB_* in .env (see .env.example).');

            return self::FAILURE;
        }

        if ($this->option('fresh')) {
            if (! $this->confirm('This will destroy ALL portal data. Continue?', false)) {
                return self::SUCCESS;
            }

            Artisan::call('migrate:fresh', [
                '--database' => $connection,
                '--path' => 'database/migrations/portal',
                '--force' => true,
            ]);
        } else {
            Artisan::call('migrate', [
                '--database' => $connection,
                '--path' => 'database/migrations/portal',
                '--force' => true,
            ]);
        }

        $this->output->write(Artisan::output());

        if ($this->option('seed')) {
            Artisan::call('db:seed', ['--class' => 'PortalDatabaseSeeder', '--force' => true]);
            $this->output->write(Artisan::output());
        }

        if ($this->option('bulk')) {
            $this->info('Running bulk portal dataset seeder (this may take a few minutes)…');
            Artisan::call('db:seed', ['--class' => 'PortalBulkDataSeeder', '--force' => true]);
            $this->output->write(Artisan::output());
        }

        $this->info('Portal migrations completed.');

        return self::SUCCESS;
    }
}
