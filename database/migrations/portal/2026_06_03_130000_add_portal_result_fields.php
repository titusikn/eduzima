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
            $table->string('grade', 8)->nullable()->after('passed');
            $table->unsignedInteger('rank_position')->nullable()->after('grade');
            $table->unsignedInteger('total_participants')->nullable()->after('rank_position');
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->table('portal_exam_attempts', function (Blueprint $table) {
            $table->dropColumn(['grade', 'rank_position', 'total_participants']);
        });
    }
};
