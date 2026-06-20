<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'cbt_portal';

    public function up(): void
    {
        Schema::connection($this->connection)->table('portal_exam_attempts', function (Blueprint $table) {
            $table->string('practice_mode', 16)->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->table('portal_exam_attempts', function (Blueprint $table) {
            $table->dropColumn('practice_mode');
        });
    }
};
