<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    protected $connection = 'cbt_portal';

    public function up(): void
    {
        $defaultAttempts = max(1, (int) config('cbt_portal.default_plan_attempts', 5));

        DB::connection($this->connection)
            ->table('portal_plans')
            ->whereNull('attempt_limit')
            ->update(['attempt_limit' => $defaultAttempts]);

        DB::connection($this->connection)
            ->table('portal_plans')
            ->where('billing_cycle', 'one_time')
            ->whereNotNull('duration_days')
            ->update(['duration_days' => null]);
    }

    public function down(): void
    {
        // No rollback — attempt-based billing replaces time-based defaults.
    }
};
