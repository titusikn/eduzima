<?php

namespace App\Services;

use App\Enums\DatabaseStrategy;
use App\Models\School;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Prepares per-tenant database connections (dedicated DB strategy).
 * Provisioning is stubbed — wire to your hosting/DB automation when ready.
 */
class TenantDatabaseManager
{
    public function connectionName(School $school): string
    {
        if ($school->usesDedicatedDatabase()) {
            return $school->database_connection;
        }

        return config('database.default');
    }

    public function configureConnection(School $school): void
    {
        if (! $school->usesDedicatedDatabase()) {
            return;
        }

        $name = $school->database_connection;

        if (Config::has("database.connections.{$name}")) {
            return;
        }

        $template = config('database.connections.tenant_template', config('database.connections.pgsql'));

        Config::set("database.connections.{$name}", array_merge($template, [
            'database' => $this->databaseNameForSchool($school),
        ]));
    }

    public function databaseNameForSchool(School $school): string
    {
        return 'tenant_'.$school->id.'_'.Str::slug($school->slug, '_');
    }

    /**
     * @return array{connection: string, database: string}
     */
    public function provisionDedicatedDatabase(School $school): array
    {
        $connection = 'tenant_'.$school->id;
        $database = $this->databaseNameForSchool($school);

        // Hook: CREATE DATABASE, run tenant migrations on dedicated connection.
        activity()
            ->performedOn($school)
            ->withProperties(['connection' => $connection, 'database' => $database])
            ->log('Dedicated database marked for provisioning');

        return [
            'connection' => $connection,
            'database' => $database,
        ];
    }

    public function runOnTenantConnection(School $school, callable $callback): mixed
    {
        if (! $school->usesDedicatedDatabase()) {
            return $callback();
        }

        $this->configureConnection($school);
        $connection = $this->connectionName($school);

        return DB::connection($connection)->transaction(fn () => $callback());
    }
}
