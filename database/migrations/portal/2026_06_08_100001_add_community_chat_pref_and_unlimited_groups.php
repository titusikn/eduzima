<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'cbt_portal';

    public function up(): void
    {
        Schema::connection($this->connection)->table('portal_users', function (Blueprint $table) {
            $table->boolean('community_chat_enabled')->default(true)->after('status');
        });

        // A null max_members means the group accepts an unlimited number of members.
        Schema::connection($this->connection)->table('portal_study_groups', function (Blueprint $table) {
            $table->unsignedInteger('max_members')->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->table('portal_users', function (Blueprint $table) {
            $table->dropColumn('community_chat_enabled');
        });

        Schema::connection($this->connection)->table('portal_study_groups', function (Blueprint $table) {
            $table->unsignedInteger('max_members')->default(50)->change();
        });
    }
};
