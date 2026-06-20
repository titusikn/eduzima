<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('result_batches')
            ->where('is_published', true)
            ->where('is_locked', true)
            ->update(['is_locked' => false]);
    }

    public function down(): void
    {
        // No rollback — published batches should stay unlocked.
    }
};
