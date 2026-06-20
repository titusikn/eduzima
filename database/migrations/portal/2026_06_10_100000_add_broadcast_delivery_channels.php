<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'cbt_portal';

    public function up(): void
    {
        Schema::connection($this->connection)->table('portal_broadcasts', function (Blueprint $table) {
            $table->boolean('notify_in_app')->default(true)->after('link');
            $table->boolean('notify_email')->default(false)->after('notify_in_app');
            $table->unsignedInteger('emails_queued_count')->default(0)->after('recipients_count');
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->table('portal_broadcasts', function (Blueprint $table) {
            $table->dropColumn(['notify_in_app', 'notify_email', 'emails_queued_count']);
        });
    }
};
