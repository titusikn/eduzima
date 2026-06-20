<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    protected $connection = 'cbt_portal';

    public function up(): void
    {
        DB::connection($this->connection)->table('portal_users')
            ->where('role', 'admin')
            ->update(['role' => 'super_admin']);

        DB::connection($this->connection)->table('portal_users')
            ->where('role', 'moderator')
            ->update(['role' => 'cbt_administrator']);
    }

    public function down(): void
    {
        DB::connection($this->connection)->table('portal_users')
            ->where('role', 'super_admin')
            ->update(['role' => 'admin']);

        DB::connection($this->connection)->table('portal_users')
            ->where('role', 'cbt_administrator')
            ->update(['role' => 'moderator']);
    }
};
